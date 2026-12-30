<?php

namespace App\Services;

use App\Mail\RegistrationDetailsMail;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class RegistrationEmailService
{
    public function sendRegistration(Registration $registration, ?string $checkoutUrl = null): bool
    {
        if ($registration->payment_status !== 'paid') {
            Log::info('KFS registration email skipped because payment is not confirmed.', [
                'registration_reference' => $registration->registration_code,
                'payment_status' => $registration->payment_status,
            ]);

            return false;
        }

        $registration->loadMissing('race.event', 'team');
        $qrCode = $this->qrCodeFor($registration);

        return $this->deliver($registration->email, [
            'locale' => app()->getLocale(),
            'reference' => $registration->registration_code,
            'race_number' => $registration->bib_number,
            'name' => trim($registration->first_name . ' ' . $registration->last_name),
            'race_name' => $registration->race?->name ?? '—',
            'distance' => $registration->race?->distance_label ?? '—',
            'kit' => $registration->kit_type,
            'kit_label' => $registration->kitLabel(),
            'shirt_size' => $registration->shirt_size,
            'team_name' => $registration->team_name,
            'amount' => (float) $registration->amount,
            'discount_amount' => (float) $registration->discount_amount,
            'currency' => $registration->currency,
            'payment_status' => $registration->payment_status,
            'event_name' => $registration->race?->event?->translated('title'),
            'confirmation_subject' => $registration->race?->event?->confirmation_subject,
            'confirmation_message' => $registration->race?->event?->confirmation_message,
            'registered_at' => $registration->created_at?->timezone('Africa/Cairo')->format('d M Y, h:i A'),
            'checkout_url' => $checkoutUrl,
            'is_group' => false,
            'runners' => [],
            'qr_codes' => $qrCode ? [$qrCode] : [],
        ]);
    }

    public function sendTeam(Team $team, ?string $checkoutUrl = null): bool
    {
        $team->loadMissing('registrations.race.event');
        $payment = $team->payments()->latest()->first();

        if ($payment?->status !== 'paid') {
            Log::info('KFS team registration email skipped because payment is not confirmed.', [
                'team_reference' => $team->registration_code,
                'payment_status' => $payment?->status,
            ]);

            return false;
        }

        // Group registrations by each runner's own email so every runner gets their own QR/ticket directly.
        $byRecipient = $team->registrations->groupBy(function (Registration $registration) use ($team) {
            $email = strtolower(trim((string) $registration->email));

            return $email !== '' ? $email : strtolower(trim((string) $team->email));
        });

        // If all runners share one email (e.g., buyer did not specify separate runner emails), send one combined email.
        if ($byRecipient->count() <= 1 && $byRecipient->first()?->count() > 1) {
            return $this->deliverGroupSlice($team, $team->email, $team->registrations, $payment, $checkoutUrl);
        }

        $anySent = false;
        foreach ($byRecipient as $recipientEmail => $groupRegistrations) {
            if ($groupRegistrations->count() === 1) {
                $anySent = $this->sendRegistration($groupRegistrations->first(), $checkoutUrl) || $anySent;
            } else {
                $anySent = $this->deliverGroupSlice($team, $recipientEmail, $groupRegistrations, $payment, $checkoutUrl) || $anySent;
            }
        }

        return $anySent;
    }

    /** Send a group-style confirmation email containing only the specified subset of registrations. */
    private function deliverGroupSlice(Team $team, string $recipient, $registrations, ?Payment $payment, ?string $checkoutUrl): bool
    {
        $paymentDetails = $payment?->payload ?? [];

        $runners = $registrations->map(fn (Registration $registration) => [
            'reference' => $registration->registration_code,
            'race_number' => $registration->bib_number,
            'name' => trim($registration->first_name . ' ' . $registration->last_name),
            'race_name' => $registration->race?->name ?? '—',
            'distance' => $registration->race?->distance_label ?? '—',
            'kit' => $registration->kit_type,
            'kit_label' => $registration->kitLabel(),
            'shirt_size' => $registration->shirt_size,
            'amount' => (float) $registration->amount,
            'event_name' => $registration->race?->event?->translated('title'),
        ])->values()->all();

        $qrCodes = $registrations
            ->map(fn (Registration $registration) => $this->qrCodeFor($registration))
            ->filter()
            ->values()
            ->all();

        $firstReg = $registrations->first();

        return $this->deliver($recipient, [
            'locale' => app()->getLocale(),
            'reference' => $team->registration_code,
            'name' => $team->contact_name,
            'team_name' => $team->name,
            'race_name' => null,
            'distance' => null,
            'kit' => null,
            'shirt_size' => null,
            'amount' => (float) $registrations->sum('amount'),
            'discount_amount' => (float) ($paymentDetails['discount_amount'] ?? 0),
            'currency' => $payment?->currency ?? 'EGP',
            'payment_status' => $payment?->status ?? $team->status,
            'event_name' => $firstReg?->race?->event?->translated('title'),
            'confirmation_subject' => $firstReg?->race?->event?->confirmation_subject,
            'confirmation_message' => $firstReg?->race?->event?->confirmation_message,
            'registered_at' => $team->created_at?->timezone('Africa/Cairo')->format('d M Y, h:i A'),
            'checkout_url' => $checkoutUrl,
            'is_group' => true,
            'runners' => $runners,
            'qr_codes' => $qrCodes,
        ]);
    }

    /** Send one paid-payment confirmation, guarded against duplicate callbacks. */
    public function sendPaidPaymentConfirmation(Payment $payment): bool
    {
        $claimToken = (string) Str::uuid();
        $recipientIds = DB::transaction(function () use ($payment, $claimToken) {
            $lockedPayment = Payment::query()->lockForUpdate()->find($payment->id);
            if (! $lockedPayment || $lockedPayment->status !== 'paid') {
                return null;
            }

            $payload = $lockedPayment->payload ?? [];
            if (filled($payload['confirmation_email_sent_at'] ?? null) || filled($payload['confirmation_email_claim'] ?? null)) {
                return null;
            }

            $payload['confirmation_email_claim'] = $claimToken;
            $lockedPayment->update(['payload' => $payload]);

            return [
                'registration_id' => $lockedPayment->registration_id,
                'team_id' => $lockedPayment->team_id,
            ];
        });

        if (! $recipientIds) {
            return false;
        }

        $sent = false;
        try {
            if ($recipientIds['registration_id']) {
                $registration = Registration::query()->with('race.event')->find($recipientIds['registration_id']);
                $sent = $registration ? $this->sendRegistration($registration) : false;
            } elseif ($recipientIds['team_id']) {
                $team = Team::query()->with('registrations.race.event')->find($recipientIds['team_id']);
                $sent = $team ? $this->sendTeam($team) : false;
            }
        } catch (Throwable $exception) {
            Log::warning('Paid KFS registration confirmation email could not be prepared.', [
                'payment_id' => $payment->id,
                'exception' => $exception::class,
            ]);
        }

        DB::transaction(function () use ($payment, $claimToken, $sent) {
            $lockedPayment = Payment::query()->lockForUpdate()->find($payment->id);
            if (! $lockedPayment) {
                return;
            }

            $payload = $lockedPayment->payload ?? [];
            if (($payload['confirmation_email_claim'] ?? null) !== $claimToken) {
                return;
            }

            unset($payload['confirmation_email_claim']);
            if ($sent) {
                $payload['confirmation_email_sent_at'] = now()->toIso8601String();
            }

            $lockedPayment->update(['payload' => $payload]);
        });

        return $sent;
    }

    private function deliver(string $recipient, array $details): bool
    {
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            Log::warning('KFS registration email skipped because the recipient address is invalid.', [
                'registration_reference' => $details['reference'],
            ]);

            return false;
        }

        if (config('mail.default') === 'log') {
            Log::warning('KFS registration email is not being delivered because MAIL_MAILER is set to log.', [
                'registration_reference' => $details['reference'],
            ]);

            return false;
        }

        try {
            Mail::to($recipient)->send(new RegistrationDetailsMail($details));
            return true;
        } catch (Throwable $exception) {
            Log::warning('KFS registration email delivery failed.', [
                'registration_reference' => $details['reference'],
                'exception' => $exception::class,
            ]);

            return false;
        }
    }

    private function qrCodeFor(Registration $registration): ?array
    {
        $png = QrCodeService::generateRunnerQrPng($registration, 360);
        if ($png === null) {
            return null;
        }

        return [
            'reference' => $registration->registration_code,
            'name' => trim($registration->first_name . ' ' . $registration->last_name),
            'race_number' => $registration->bib_number,
            'png' => $png,
        ];
    }
}
