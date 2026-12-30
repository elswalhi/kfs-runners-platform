<?php

namespace App\Http\Controllers\Web;

use App\Mail\RunnerDataShareCodeMail;
use App\Models\RunnerAccount;
use App\Services\IdentityValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class RunnerLookupController
{
    private const CODE_LIFETIME_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Instant 1-click lookup by registered runner email (no verification code needed).
     * Never exposes raw National ID/Passport, DOB, or phone to the browser — instead returns
     * an encrypted short-lived token resolved strictly server-side on submission.
     */
    public function directLookup(Request $request): JsonResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
        ]);
        $email = $validated['email'];

        $ipKey = 'runner-direct-lookup:ip:'.$this->digest('ip', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($ipKey, 30) || RateLimiter::hit($ipKey, 60) > 30) {
            return response()->json([
                'found' => false,
                'message' => __('Too many lookup attempts. Please try again in a minute.'),
            ], 429);
        }

        $runner = RunnerAccount::query()
            ->where('email', $email)
            ->whereNotNull('email_verified_at')
            ->first();

        if (! $runner || ! $runner->hasCompleteProfile()) {
            return response()->json([
                'found' => false,
                'message' => __('No registered runner account found for this email. You can enter details manually below.'),
            ])->header('Cache-Control', 'private, no-store');
        }

        $linkedToken = Crypt::encryptString(json_encode([
            'runner_id' => $runner->id,
            'exp' => now()->addMinutes(45)->timestamp,
            'purpose' => 'group_runner_link',
        ], JSON_THROW_ON_ERROR));

        return response()->json([
            'found' => true,
            'runner' => [
                'firstName' => $runner->first_name,
                'lastName' => $runner->last_name,
                'maskedIdNumber' => $runner->maskedIdNumber(),
                'linkedToken' => $linkedToken,
            ],
            'message' => __('Runner account linked! Private ID & date of birth will be applied securely on submit.'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function sendCode(Request $request): JsonResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
        ]);
        $email = $validated['email'];

        $ipKey = 'runner-lookup-send:ip:'.$this->digest('ip', (string) $request->ip());
        $emailKey = 'runner-lookup-send:email:'.$this->digest('email', $email);

        if (RateLimiter::tooManyAttempts($ipKey, 20) || RateLimiter::tooManyAttempts($emailKey, 6)) {
            return response()->json([
                'message' => __('Too many code requests. Please try again later.'),
            ], 429);
        }

        $slot = 'runner_lookup_codes.'.$this->digest('slot', $email);
        $existing = $request->session()->get($slot);
        if (is_array($existing) && isset($existing['resend_at']) && now()->timestamp < (int) $existing['resend_at']) {
            return response()->json([
                'message' => __('Please wait a minute before requesting another code.'),
            ], 429);
        }

        RateLimiter::hit($ipKey, 3600);
        RateLimiter::hit($emailKey, 3600);

        $runner = RunnerAccount::query()
            ->where('email', $email)
            ->whereNotNull('email_verified_at')
            ->first();

        $genericMessage = __('If a registered runner account exists for that email, a 6-digit confirmation code has been sent.');

        if ($runner && $runner->hasCompleteProfile()) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $request->session()->put($slot, [
                'hash' => $this->codeHash($email, $code),
                'runner_id' => $runner->id,
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::CODE_LIFETIME_MINUTES)->timestamp,
                'resend_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS)->timestamp,
            ]);

            try {
                Mail::to($runner->email)->send(new RunnerDataShareCodeMail($code, self::CODE_LIFETIME_MINUTES));
            } catch (Throwable $exception) {
                $request->session()->forget($slot);
                Log::warning('Runner lookup consent code could not be delivered.', ['exception' => $exception::class]);
            }
        }

        return response()->json([
            'message' => $genericMessage,
            'sent' => true,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function verifyCode(Request $request): JsonResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'code' => ['required', 'string', 'max:24'],
        ]);

        $ipKey = 'runner-lookup-verify:ip:'.$this->digest('ip', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($ipKey, 30) || RateLimiter::hit($ipKey, 60) > 30) {
            return response()->json([
                'message' => __('Too many verification attempts. Please try again in a minute.'),
            ], 429);
        }

        $email = $validated['email'];
        $code = IdentityValidationService::normalizeDigits(trim($validated['code']));
        if (! preg_match('/\A[0-9]{6}\z/', $code)) {
            return response()->json([
                'message' => __('Enter the 6-digit code sent to that email.'),
            ], 422);
        }

        $slot = 'runner_lookup_codes.'.$this->digest('slot', $email);
        $entry = $request->session()->get($slot);

        if (! is_array($entry) || empty($entry['hash']) || empty($entry['runner_id']) || now()->timestamp > (int) ($entry['expires_at'] ?? 0)) {
            $request->session()->forget($slot);

            return response()->json([
                'message' => __('This code is invalid or expired. Please request a new code.'),
            ], 422);
        }

        if (($entry['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            $request->session()->forget($slot);

            return response()->json([
                'message' => __('This code has reached its attempt limit. Request a new code.'),
            ], 422);
        }

        if (! hash_equals($entry['hash'], $this->codeHash($email, $code))) {
            $entry['attempts'] = ($entry['attempts'] ?? 0) + 1;
            if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
                $request->session()->forget($slot);
            } else {
                $request->session()->put($slot, $entry);
            }

            return response()->json([
                'message' => __('The code does not match. Please check and try again.'),
            ], 422);
        }

        $request->session()->forget($slot);
        $runner = RunnerAccount::find($entry['runner_id']);
        if (! $runner || ! $runner->hasCompleteProfile()) {
            return response()->json([
                'message' => __('Runner profile could not be loaded.'),
            ], 404);
        }

        return response()->json([
            'runner' => [
                'firstName' => $runner->first_name,
                'lastName' => $runner->last_name,
                'email' => $runner->email,
                'phone' => $runner->phone,
                'birthDate' => $runner->birth_date?->toDateString(),
                'gender' => $runner->gender,
                'idNumber' => $runner->savedIdNumber(),
                'maskedIdNumber' => $runner->maskedIdNumber(),
                'teamName' => $runner->team_name,
            ],
            'message' => __('Runner details loaded successfully.'),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function codeHash(string $email, string $code): string
    {
        return $this->digest('code', $email."\0".$code);
    }

    private function digest(string $purpose, string $value): string
    {
        return hash_hmac('sha256', "runner-lookup:{$purpose}\0".$value, Crypt::getKey());
    }
}
