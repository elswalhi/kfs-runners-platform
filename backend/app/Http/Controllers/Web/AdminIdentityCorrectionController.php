<?php

namespace App\Http\Controllers\Web;

use App\Models\AuditLog;
use App\Models\IdentityCorrectionRequest;
use App\Services\IdentityValidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminIdentityCorrectionController
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $query = IdentityCorrectionRequest::with(['runnerAccount', 'reviewer'])->latest('id');

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        $requests = $query->paginate(20)->appends(['status' => $status]);
        $pendingCount = IdentityCorrectionRequest::where('status', 'pending')->count();

        return view('admin.identity-corrections', compact('requests', 'status', 'pendingCount'));
    }

    public function review(Request $request, IdentityCorrectionRequest $correctionRequest): RedirectResponse
    {
        abort_unless($correctionRequest->status === 'pending', 422, __('This request has already been reviewed.'));

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['decision'] === 'approved') {
            $runner = $correctionRequest->runnerAccount;
            $field = $correctionRequest->field_name;
            $requestedValue = (string) $correctionRequest->requested_value;

            $rules = match ($field) {
                'first_name', 'last_name' => ['required', 'string', 'min:2', 'max:100'],
                'nationality' => ['required', 'string', Rule::in(array_keys(IdentityValidationService::countries()))],
                'gender' => ['required', Rule::in(['male', 'female'])],
                'birth_date' => ['required', 'date_format:Y-m-d', 'before:today'],
                'id_type' => ['required', Rule::in(['national_id', 'passport'])],
                'id_number' => ['required', 'string', IdentityValidationService::idNumberRule($runner->nationality, $runner->id_type)],
                default => ['required', 'string'],
            };

            $validator = Validator::make(['value' => $requestedValue], ['value' => $rules]);
            if ($validator->fails()) {
                return back()->withErrors(['review_notes' => $validator->errors()->first('value')]);
            }

            DB::transaction(function () use ($correctionRequest, $runner, $field, $requestedValue, $data, $request) {
                $oldValue = $field === 'id_number' ? $runner->maskedIdNumber() : (string) ($field === 'birth_date' ? $runner->birth_date?->toDateString() : $runner->getAttribute($field));

                $newVal = $field === 'id_number'
                    ? IdentityValidationService::normalizeIdNumber($requestedValue)
                    : ($field === 'nationality' ? strtoupper($requestedValue) : $requestedValue);

                $runner->forceFill([$field => $newVal])->save();

                $correctionRequest->update([
                    'status' => 'approved',
                    'reviewed_by' => auth()->id(),
                    'review_notes' => $data['review_notes'] ?? null,
                    'reviewed_at' => now(),
                ]);

                $loggedNew = $field === 'id_number' ? $runner->maskedIdNumber() : (string) $newVal;

                AuditLog::record(
                    action: 'identity_correction.approved',
                    auditable: $runner,
                    oldValues: [$field => $oldValue],
                    newValues: [$field => $loggedNew, 'request_id' => $correctionRequest->id],
                    userId: auth()->id(),
                    ip: $request->ip(),
                );
            });

            return back()->with('success', __('Identity correction approved and recorded in audit log.'));
        }

        $correctionRequest->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'review_notes' => $data['review_notes'] ?? null,
            'reviewed_at' => now(),
        ]);

        AuditLog::record(
            action: 'identity_correction.rejected',
            auditable: $correctionRequest->runnerAccount,
            oldValues: ['request_id' => $correctionRequest->id, 'field' => $correctionRequest->field_name],
            newValues: ['status' => 'rejected', 'review_notes' => $data['review_notes'] ?? null],
            userId: auth()->id(),
            ip: $request->ip(),
        );

        return back()->with('success', __('Identity correction request rejected.'));
    }
}
