<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\PublicRegistrationController;
use App\Models\AppSetting;
use App\Models\Event;
use App\Models\EventInvitation;
use App\Models\Race;
use App\Models\Registration;
use App\Models\Team;
use App\Services\BibNumberService;
use App\Services\EasyKashCashApi;
use App\Services\RegistrationEmailService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

class PublicSiteController
{
    public function home()
    {
        return view('site.home');
    }

    public function event()
    {
        $currentEvent = Event::query()->where('is_default', true)->first()
            ?? Event::query()->where('is_current', true)->orderByDesc('starts_at')->first();
        $racesQuery = $currentEvent
            ? $currentEvent->races()
            : Race::query()->whereNull('event_id');
        $races = $racesQuery
            ->where('is_active', true)
            ->with(['kitPrices' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $raceDate = $currentEvent?->starts_at?->format('Y-m-d') ?? AppSetting::get('race_date', '2026-11-20');
        $raceTime = $currentEvent?->starts_at?->format('H:i') ?? AppSetting::get('race_time', '07:00');
        $raceDateFormatted = \Illuminate\Support\Carbon::parse($raceDate)->format('l, d F Y');
        $raceDateTime = \Illuminate\Support\Carbon::parse($raceDate . ' ' . $raceTime, 'Africa/Cairo')->toIso8601String();
        $countdownEnabled = $currentEvent?->countdown_enabled ?? (bool) AppSetting::get('countdown_enabled', true);
        $eventLocation = $currentEvent?->translated('location') ?: __('Kafr El-Sheikh, Egypt');

        return view('site.event', compact('currentEvent', 'eventLocation', 'races', 'raceDate', 'raceTime', 'raceDateFormatted', 'raceDateTime', 'countdownEnabled'));
    }

    public function register(Request $request)
    {
        $sessionReference = session()->pull('kfs_last_payment_reference');
        $returnReference = $request->query('customerReference')
            ?: $request->query('reference')
            ?: $sessionReference;

        $event = $request->filled('event')
            ? Event::query()->where('slug', $request->query('event'))->first()
            : null;

        if (! $event && filled($returnReference)) {
            $event = Registration::query()
                ->with('race.event')
                ->where('registration_code', $returnReference)
                ->first()?->race?->event;

            if (! $event && is_string($returnReference) && str_starts_with($returnReference, 'KFS-GRP-')) {
                $team = Team::query()->where('registration_code', $returnReference)->first();
                $event = $team?->registrations()->with('race.event')->first()?->race?->event;
            }
        }

        $event ??= Event::query()->where('is_default', true)->first()
            ?? Event::query()->where('is_current', true)->where('registration_enabled', true)->orderByDesc('starts_at')->first();

        return $this->renderRegistration($request, $event, $returnReference);
    }

    public function registerForEvent(Request $request, Event $event)
    {
        if ($request->query->has('invite')) {
            $token = $request->query('invite');
            $request->session()->forget('event_invitation.'.$event->id);
            $request->session()->forget('kfs_last_payment_reference');
            if ($event->invitation_required && is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token)
                && EventInvitation::query()->where('event_id', $event->id)->where('token_hash', hash('sha256', $token))->whereNull('used_at')->whereNull('revoked_at')->exists()) {
                $request->session()->put('event_invitation.'.$event->id, $token);
            }
            return redirect()->route('events.register', ['event' => $event->slug])
                ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
        }
        $returnReference = $request->query('customerReference')
            ?: $request->query('reference')
            ?: session()->pull('kfs_last_payment_reference');

        abort_unless($event->registration_enabled || filled($returnReference), 404);

        return $this->renderRegistration($request, $event, $returnReference);
    }

    private function renderRegistration(Request $request, ?Event $event, ?string $returnReference)
    {
        $racesQuery = $event
            ? $event->races()
            : Race::query()->whereNull('event_id');

        $races = $racesQuery
            ->where('is_active', true)
            ->with(['kitPrices' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        if (! $event && $races->isEmpty()) {
            $races = Race::query()->where('is_active', true)
                ->with(['kitPrices' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('sort_order')->get();
        }

        $eventName = $event?->translated('title');
        $registrationOpen = $event?->registration_enabled ?? true;
        $runner = auth('runner')->user();
        $returningFromPayment = filled($returnReference) || $request->session()->has('payment_reference');

        if ($event?->invitation_required && ! $returningFromPayment) {
            $token = $request->session()->get('event_invitation.'.$event->id);
            $validInvitation = is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token)
                && EventInvitation::query()->where('event_id', $event->id)->where('token_hash', hash('sha256', $token))->whereNull('used_at')->whereNull('revoked_at')->exists();
            if (! $validInvitation) {
                $request->session()->forget('event_invitation.'.$event->id);
                return response()->view('site.runner.invitation-required', compact('eventName'))
                    ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
            }
        }

        if ($registrationOpen && ! $returningFromPayment && $runner && ! $runner->hasCompleteProfile()) {
            return $this->requireRunnerProfile([
                'event' => $event?->slug,
                'race' => $request->query('race'),
                'kit' => $request->query('kit'),
            ]);
        }

        if ($registrationOpen && ($event?->is_published ?? true) && $races->isNotEmpty()
            && ! $runner && ! $request->boolean('guest')
            && blank($returnReference) && ! $request->session()->hasAny(['payment_error', 'payment_reference', 'errors'])) {
            $race = $request->query('race');
            $kit = $request->query('kit');
            $selection = array_filter([
                'race' => is_string($race) && $races->contains('slug', $race) ? $race : null,
                'kit' => is_string($kit) && $races->contains(fn ($race) => $race->kitPrices->contains('kit_type', $kit)) ? $kit : null,
            ]);
            $guestUrl = $event
                ? route('events.register', ['event' => $event->slug, 'guest' => 1, ...$selection])
                : route('register', ['guest' => 1, ...$selection]);
            $signInUrl = route('runner.login', array_filter([
                'event' => $event?->slug,
                'return' => 'registration',
                ...$selection,
            ]));

            return response()->view('site.runner.entry', compact('eventName', 'guestUrl', 'signInUrl'))
                ->header('Cache-Control', 'private, no-store');
        }

        $canUseSavedRunnerDetails = $runner !== null && $registrationOpen && ! $returningFromPayment;

        return response()->view('site.register', compact('event', 'eventName', 'registrationOpen', 'races', 'returnReference', 'canUseSavedRunnerDetails'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function storeRegistration(Request $request, PublicRegistrationController $registrations, EasyKashCashApi $easyKash, RegistrationEmailService $registrationEmails, BibNumberService $bibNumbers)
    {
        $request->request->remove('invitation_token');
        $invitationEvent = $request->filled('event')
            ? Event::query()->where('slug', $request->input('event'))->first()
            : (Event::query()->where('is_default', true)->first() ?? Event::query()->where('is_current', true)->where('registration_enabled', true)->orderByDesc('starts_at')->first());
        if ($invitationEvent?->invitation_required) {
            $request->merge(['invitation_token' => $request->session()->get('event_invitation.'.$invitationEvent->id)]);
        }
        $runner = auth('runner')->user();
        if ($runner && ! $runner->hasCompleteProfile()) {
            return $this->requireRunnerProfile($request->only(['event', 'race', 'kit']));
        }

        $response = $registrations->store($request, $easyKash, $registrationEmails, $bibNumbers, $runner?->getKey());

        if (! $response instanceof JsonResponse) {
            return back()->withInput($request->except(['invitation_token', 'idFile', 'terms']))->with('payment_error', 'We could not start the registration. Please try again.');
        }

        $payload = $response->getData(true);
        if ($response->getStatusCode() === 201) {
            if ($invitationEvent?->invitation_required) $request->session()->forget('event_invitation.'.$invitationEvent->id);
            $reference = data_get($payload, 'payment.reference') ?: data_get($payload, 'data.reference');
            if ($reference) {
                $request->session()->put('kfs_last_payment_reference', $reference);
            }

            if (filled(data_get($payload, 'payment.redirect_url'))) {
                return redirect()->away(data_get($payload, 'payment.redirect_url'));
            }

            if (data_get($payload, 'data.payment_status') === 'paid') {
                return redirect()->route('register', [
                    'customerReference' => $reference,
                    'status' => 'PAID',
                ]);
            }
        }

        return redirect()->route('register', array_filter(['event' => $request->input('event')]))
            ->withInput($request->except(['idFile', 'terms', 'invitation_token']))
            ->with('payment_error', data_get($payload, 'message', 'We could not start payment. Please contact the race team.'))
            ->with('payment_reference', data_get($payload, 'data.reference'));
    }

    private function requireRunnerProfile(array $selection)
    {
        $context = array_filter($selection, fn ($value) => is_string($value) && $value !== '');

        return redirect()->route('runner.account', [...$context, 'return' => 'registration']);
    }
}
