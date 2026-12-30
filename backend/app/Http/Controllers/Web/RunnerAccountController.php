<?php

namespace App\Http\Controllers\Web;

use App\Mail\RunnerResetPasswordMail;
use App\Mail\RunnerSignInCodeMail;
use App\Mail\RunnerVerifyEmailMail;
use App\Models\Event;
use App\Models\IdentityCorrectionRequest;
use App\Models\RunnerAccount;
use App\Models\RunnerEmailChallenge;
use App\Services\IdentityValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

class RunnerAccountController
{
    private const CODE_LIFETIME_MINUTES = 10;

    private const RESEND_DELAY_SECONDS = 60;

    private const CODE_ATTEMPTS = 5;

    public function login(Request $request): RedirectResponse|Response
    {
        $context = $this->eventContext($request->query());

        if (Auth::guard('runner')->check()) {
            return $this->redirectAfterLogin($context);
        }

        return $this->authPage($context);
    }

    public function showSignup(Request $request): RedirectResponse|Response
    {
        $context = $this->eventContext($request->query());

        if (Auth::guard('runner')->check()) {
            return $this->redirectAfterLogin($context);
        }

        return response()->view('site.runner.signup', [
            ...$context,
            'countries' => IdentityValidationService::countries(),
            'dialCodes' => IdentityValidationService::dialCodes(),
            'returnUrl' => $this->registrationUrl($context, guest: true),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function register(Request $request): RedirectResponse
    {
        $context = $this->eventContext($request->all());
        $parameters = $this->contextParameters($context);

        if (Auth::guard('runner')->check()) {
            return $this->redirectAfterLogin($context);
        }

        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $nationality = strtoupper(trim((string) $request->input('nationality', 'EG')));
        $idType = strtolower(trim((string) $request->input('id_type', 'national_id')));
        $dialCode = trim((string) $request->input('phone_country_code', '+20'));
        $validCountries = array_keys(IdentityValidationService::countries());

        $validator = Validator::make($request->all(), [
            'first_name' => ['required', 'string', 'min:2', 'max:100'],
            'last_name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:190', Rule::unique('runner_accounts', 'email')],
            'phone_country_code' => ['required', 'string', 'max:8', 'regex:/\A\+[0-9]{1,6}\z/'],
            'phone' => ['required', 'string', 'max:32', IdentityValidationService::phoneRule($dialCode)],
            'nationality' => ['required', 'string', Rule::in($validCountries)],
            'country_of_residence' => ['nullable', 'string', Rule::in($validCountries)],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before:today'],
            'id_type' => ['required', Rule::in(['national_id', 'passport'])],
            'id_number' => ['required', 'string', 'max:100', IdentityValidationService::idNumberRule($nationality, $idType)],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'team_name' => ['nullable', 'string', 'max:120'],
        ], [], [
            'first_name' => __('First name'),
            'last_name' => __('Last name'),
            'email' => __('Email address'),
            'phone_country_code' => __('Country code'),
            'phone' => __('Phone number'),
            'nationality' => __('Nationality'),
            'country_of_residence' => __('Country of residence'),
            'gender' => __('Gender'),
            'birth_date' => __('Date of birth'),
            'id_type' => __('ID type'),
            'id_number' => __('National ID / Passport'),
            'password' => __('Password'),
        ]);

        if ($validator->fails()) {
            return redirect()->route('runner.signup', $parameters)
                ->withErrors($validator)
                ->withInput($request->except(['password', 'password_confirmation', 'id_number']));
        }

        $data = $validator->validated();
        $runner = RunnerAccount::create([
            'first_name' => trim($data['first_name']),
            'last_name' => trim($data['last_name']),
            'email' => $data['email'],
            'password' => $data['password'],
            'phone_country_code' => $data['phone_country_code'],
            'phone' => IdentityValidationService::normalizePhone($data['phone_country_code'], $data['phone']),
            'nationality' => strtoupper($data['nationality']),
            'country_of_residence' => strtoupper($data['country_of_residence'] ?? $data['nationality']),
            'gender' => $data['gender'],
            'birth_date' => $data['birth_date'],
            'id_type' => $data['id_type'],
            'id_number' => IdentityValidationService::normalizeIdNumber($data['id_number']),
            'team_name' => filled($data['team_name'] ?? null) ? trim($data['team_name']) : null,
            'identity_locked_at' => now(),
            'email_verified_at' => null,
        ]);

        Auth::guard('runner')->login($runner);
        $this->sendVerificationEmailTo($runner, $context);

        return redirect()->route('runner.verification.notice', $parameters)
            ->with('status', __('Account created! Please verify your email address to unlock booking.'));
    }

    public function passwordLogin(Request $request): RedirectResponse
    {
        $context = $this->eventContext($request->all());
        $parameters = $this->contextParameters($context);

        if (Auth::guard('runner')->check()) {
            return $this->redirectAfterLogin($context);
        }

        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $throttleKey = 'runner-login:'.$this->digest('ip-email', $request->ip().'|'.$credentials['email']);
        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            return redirect()->route('runner.login', [...$parameters, 'mode' => 'password'])
                ->withInput(['email' => $credentials['email']])
                ->withErrors(['email' => __('Too many login attempts. Please try again in a minute.')]);
        }

        $runner = RunnerAccount::where('email', $credentials['email'])->first();
        if (! $runner || ! $runner->hasPassword()) {
            RateLimiter::hit($throttleKey, 60);

            $message = ($runner && ! $runner->hasPassword())
                ? __('This account uses email code sign-in. Sign in with a code and set a password from your account page.')
                : __('These credentials do not match our records.');

            return redirect()->route('runner.login', [...$parameters, 'mode' => 'password'])
                ->withInput(['email' => $credentials['email']])
                ->withErrors(['email' => $message]);
        }

        if (! Hash::check($credentials['password'], $runner->password)) {
            RateLimiter::hit($throttleKey, 60);

            return redirect()->route('runner.login', [...$parameters, 'mode' => 'password'])
                ->withInput(['email' => $credentials['email']])
                ->withErrors(['email' => __('These credentials do not match our records.')]);
        }

        RateLimiter::clear($throttleKey);
        Auth::guard('runner')->login($runner, $request->boolean('remember'));

        if ($runner->email_verified_at === null) {
            return redirect()->route('runner.verification.notice', $parameters);
        }

        return $this->redirectAfterLogin($context);
    }

    public function verifyEmailNotice(Request $request): RedirectResponse|Response
    {
        $context = $this->eventContext($request->query());
        $runner = Auth::guard('runner')->user();
        if (! $runner) {
            return redirect()->route('runner.login', $this->contextParameters($context));
        }

        if ($runner->email_verified_at !== null) {
            return $this->redirectAfterLogin($context);
        }

        return response()->view('site.runner.verify-email', [
            ...$context,
            'runner' => $runner,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $context = $this->eventContext($request->query());
        $runner = RunnerAccount::findOrFail($id);

        if (! hash_equals($hash, sha1($runner->email))) {
            abort(403, __('Invalid verification link.'));
        }

        if ($runner->email_verified_at === null) {
            $runner->forceFill(['email_verified_at' => now()])->save();
        }

        if (! Auth::guard('runner')->check()) {
            Auth::guard('runner')->login($runner);
        }

        return $this->redirectAfterLogin($context)
            ->with('status', __('Your email address has been verified.'));
    }

    public function resendVerificationEmail(Request $request): RedirectResponse
    {
        $context = $this->eventContext($request->all());
        $parameters = $this->contextParameters($context);
        $runner = Auth::guard('runner')->user();
        if (! $runner) {
            return redirect()->route('runner.login', $parameters);
        }

        if ($runner->email_verified_at !== null) {
            return $this->redirectAfterLogin($context);
        }

        $key = 'runner-verify-resend:'.$this->digest('email', $runner->email);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return redirect()->route('runner.verification.notice', $parameters)
                ->withErrors(['email' => __('Please wait before requesting another verification email.')]);
        }
        RateLimiter::hit($key, 300);

        $this->sendVerificationEmailTo($runner, $context);

        return redirect()->route('runner.verification.notice', $parameters)
            ->with('status', __('A fresh verification link has been sent to your email.'));
    }

    public function showForgotPassword(Request $request): RedirectResponse|Response
    {
        $context = $this->eventContext($request->query());
        if (Auth::guard('runner')->check()) {
            return $this->redirectAfterLogin($context);
        }

        return response()->view('site.runner.forgot-password', [
            ...$context,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $context = $this->eventContext($request->all());
        $parameters = $this->contextParameters($context);

        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
        $email = $request->validate(['email' => ['required', 'email', 'max:190']])['email'];

        $key = 'runner-reset-send:'.$this->digest('email', $email);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return redirect()->route('runner.password.request', $parameters)
                ->withErrors(['email' => __('Too many reset requests. Please try again later.')]);
        }
        RateLimiter::hit($key, 3600);

        $runner = RunnerAccount::where('email', $email)->first();
        if ($runner) {
            $token = Password::broker('runners')->createToken($runner);
            $resetUrl = route('runner.password.reset', [
                'token' => $token,
                'email' => $runner->email,
                ...$parameters,
            ]);

            try {
                Mail::to($runner->email)->send(new RunnerResetPasswordMail($resetUrl, 60));
            } catch (Throwable $exception) {
                Log::warning('Runner password reset email could not be sent.', ['exception' => $exception::class]);
            }
        }

        return redirect()->route('runner.password.request', $parameters)
            ->with('status', __('If an account exists for that email, a password reset link has been sent.'));
    }

    public function showResetPassword(Request $request, string $token): Response
    {
        $context = $this->eventContext($request->query());

        return response()->view('site.runner.reset-password', [
            ...$context,
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $context = $this->eventContext($request->all());
        $parameters = $this->contextParameters($context);

        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::broker('runners')->reset(
            $validated,
            function (RunnerAccount $runner, string $password): void {
                $runner->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return redirect()->route('runner.password.reset', ['token' => $validated['token'], 'email' => $validated['email'], ...$parameters])
                ->withErrors(['email' => __($status)]);
        }

        return redirect()->route('runner.login', [...$parameters, 'mode' => 'password'])
            ->with('status', __('Your password has been reset. You can now sign in.'));
    }

    public function setPassword(Request $request): RedirectResponse
    {
        $context = $this->eventContext($request->all());
        $parameters = $this->contextParameters($context);
        $runner = Auth::guard('runner')->user();
        if (! $runner) {
            return redirect()->route('runner.login', $parameters);
        }

        $rules = [
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ];
        if ($runner->hasPassword()) {
            $rules['current_password'] = ['required', 'string'];
        }

        $validated = $request->validate($rules);

        if ($runner->hasPassword() && ! Hash::check($validated['current_password'], $runner->password)) {
            return redirect()->route('runner.account', $parameters)
                ->withErrors(['current_password' => __('Your current password is incorrect.')]);
        }

        $runner->forceFill(['password' => $validated['password']])->save();

        return redirect()->route('runner.account', $parameters)
            ->with('status', __('Your password has been updated.'));
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $context = $this->eventContext($request->all());
        if (Auth::guard('runner')->check()) {
            return $this->redirectAfterLogin($context);
        }

        $sessionKey = $this->sessionKey($request);
        $resending = ! $request->has('email');
        if ($resending) {
            $challenge = RunnerEmailChallenge::find($sessionKey);
            if (! $challenge) {
                return redirect()->route('runner.login', $this->contextParameters($context));
            }

            $context = $this->challengeContext($challenge);
            $request->merge(['email' => $challenge->email]);
        }

        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
        $email = $request->validate(['email' => ['required', 'email', 'max:190']])['email'];
        $parameters = $this->contextParameters($context);
        $backToAuth = fn () => redirect()->route($resending ? 'runner.verify' : 'runner.login', $parameters);

        $mailer = config('mail.default');
        $transport = config("mail.mailers.{$mailer}.transport");
        $localLog = app()->isLocal() && $transport === 'log';
        if (in_array($transport, ['log', 'array'], true) && ! $localLog && ! app()->environment('testing')) {
            return $backToAuth()->withErrors(['email' => __('Email sign-in is temporarily unavailable. You can continue as a guest.')]);
        }

        $ipKey = 'runner-code-send:ip:'.$this->digest('ip', (string) $request->ip());
        $emailKey = 'runner-code-send:email:'.$this->digest('email', $email);

        if (RateLimiter::tooManyAttempts($ipKey, 15) || RateLimiter::tooManyAttempts($emailKey, 5)) {
            return $backToAuth()->withErrors(['email' => __('Too many sign-in codes requested. Please try again later.')]);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = now();
        $values = [
            'email' => $email,
            'code_hash' => $this->codeHash($sessionKey, $code),
            'event_slug' => $context['eventSlug'],
            'race_slug' => $context['raceSlug'],
            'kit' => $context['kit'],
            'return_to_registration' => $context['returnToRegistration'],
            'attempts' => 0,
            'expires_at' => $now->copy()->addMinutes(self::CODE_LIFETIME_MINUTES),
            'resend_at' => $now->copy()->addSeconds(self::RESEND_DELAY_SECONDS),
        ];

        $updated = RunnerEmailChallenge::query()
            ->whereKey($sessionKey)
            ->where('resend_at', '<=', $now)
            ->update($values);

        if (! $updated && ! RunnerEmailChallenge::query()->insertOrIgnore(['session_key' => $sessionKey, ...$values])) {
            return $backToAuth()->withErrors(['email' => __('Please wait a minute before requesting another code.')]);
        }

        if (RateLimiter::hit($ipKey, 3600) > 15 || RateLimiter::hit($emailKey, 3600) > 5) {
            RunnerEmailChallenge::query()->whereKey($sessionKey)->where('code_hash', $values['code_hash'])->delete();

            return redirect()->route('runner.login', $parameters)
                ->withErrors(['email' => __('Too many sign-in codes requested. Please try again later.')]);
        }

        try {
            Mail::to($email)->send(new RunnerSignInCodeMail($code, self::CODE_LIFETIME_MINUTES));
        } catch (Throwable $exception) {
            RunnerEmailChallenge::query()->whereKey($sessionKey)->where('code_hash', $values['code_hash'])->delete();
            Log::warning('Runner sign-in code could not be delivered.', ['exception' => $exception::class]);

            return redirect()->route('runner.login', $parameters)
                ->withInput(['email' => $email])
                ->withErrors(['email' => __('We could not send a sign-in code. Please try again.')]);
        }

        RunnerEmailChallenge::query()->where('expires_at', '<', $now->copy()->subDay())->limit(100)->delete();

        $status = $localLog
            ? __('The sign-in code was written to the local application log.')
            : __('A sign-in code is on its way to your email.');

        return redirect()->route('runner.verify', $parameters)->with('status', $status);
    }

    public function verify(Request $request): RedirectResponse|Response
    {
        $challenge = RunnerEmailChallenge::find($this->sessionKey($request));
        $context = $challenge ? $this->challengeContext($challenge) : $this->eventContext($request->query());

        if (Auth::guard('runner')->check()) {
            return $this->redirectAfterLogin($context);
        }

        if (! $challenge) {
            return redirect()->route('runner.login', $this->contextParameters($context));
        }

        return $this->authPage($context, $challenge);
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $context = $this->eventContext($request->all());
        if (Auth::guard('runner')->check()) {
            return $this->redirectAfterLogin($context);
        }

        $verifyKey = 'runner-code-verify:ip:'.$this->digest('ip', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($verifyKey, 30) || RateLimiter::hit($verifyKey, 60) > 30) {
            return redirect()->route('runner.verify', $this->contextParameters($context))
                ->withErrors(['code' => __('Too many verification attempts. Please try again in a minute.')]);
        }

        $code = $request->input('code');
        if (! is_string($code) || strlen($code) > 24 || ! preg_match('/\A[0-9]{6}\z/', $code = IdentityValidationService::normalizeDigits(trim($code)))) {
            return redirect()->route('runner.verify', $this->contextParameters($context))
                ->withErrors(['code' => __('Enter the six-digit code from your email.')]);
        }

        $sessionKey = $this->sessionKey($request);
        $result = DB::transaction(function () use ($sessionKey, $code) {
            $challenge = RunnerEmailChallenge::query()->whereKey($sessionKey)->lockForUpdate()->first();

            if (! $challenge) {
                return ['error' => __('This code has expired. Request a new code to continue.'), 'missing' => true];
            }
            if ($challenge->expires_at->isPast()) {
                return ['error' => __('This code has expired. Request a new code to continue.')];
            }
            if ($challenge->attempts >= self::CODE_ATTEMPTS) {
                return ['error' => __('This code has reached its attempt limit. Request a new code.')];
            }
            if (! hash_equals($challenge->code_hash, $this->codeHash($sessionKey, $code))) {
                $challenge->increment('attempts');
                $error = $challenge->attempts >= self::CODE_ATTEMPTS
                    ? __('This code has reached its attempt limit. Request a new code.')
                    : __('The code does not match. Check your latest email and try again.');

                return ['error' => $error];
            }

            $runner = RunnerAccount::firstOrCreate(
                ['email' => $challenge->email],
                ['email_verified_at' => now()],
            );
            if ($runner->email_verified_at === null) {
                $runner->forceFill(['email_verified_at' => now()])->save();
            }
            $challenge->delete();

            return ['runner' => $runner, 'challenge' => $challenge];
        }, 3);

        if (! isset($result['runner'])) {
            return redirect()->route(isset($result['missing']) ? 'runner.login' : 'runner.verify', $this->contextParameters($context))
                ->withErrors(['code' => $result['error']]);
        }

        /** @var RunnerAccount $runner */
        $runner = $result['runner'];
        $context = $this->challengeContext($result['challenge']);

        Auth::guard('runner')->login($runner);

        return $this->redirectAfterLogin($context);
    }

    public function account(Request $request): RedirectResponse|Response
    {
        $context = $this->eventContext($request->query());
        $runner = Auth::guard('runner')->user();
        if (! $runner) {
            return redirect()->route('runner.login', $this->contextParameters($context));
        }

        $registrations = $runner->registrations()
            ->select(['id', 'registration_code', 'bib_number', 'race_id', 'first_name', 'last_name',
                'kit_type', 'shirt_size', 'status', 'payment_status', 'created_at'])
            ->with('race.event')
            ->latest('id')
            ->paginate(10)
            ->appends($this->contextParameters($context));

        $correctionRequests = $runner->identityCorrectionRequests()
            ->latest('id')
            ->limit(10)
            ->get();

        return response()->view('site.runner.account', [
            ...$context,
            'runner' => $runner,
            'registrations' => $registrations,
            'correctionRequests' => $correctionRequests,
            'countries' => IdentityValidationService::countries(),
            'dialCodes' => IdentityValidationService::dialCodes(),
            'onboarding' => ! $runner->hasCompleteProfile(),
            'identityLocked' => $runner->isIdentityLocked(),
            'hasSavedId' => $runner->savedIdNumber() !== null,
            'maskedId' => $runner->maskedIdNumber(),
            'returnUrl' => $this->registrationUrl($context),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $context = $this->eventContext($request->all());
        $parameters = $this->contextParameters($context);
        $runner = Auth::guard('runner')->user();
        if (! $runner) {
            return redirect()->route('runner.login', $parameters);
        }

        $validCountries = array_keys(IdentityValidationService::countries());
        $dialCode = trim((string) $request->input('phone_country_code', $runner->phone_country_code ?: '+20'));

        // If identity is already locked, never trust client-supplied modifications to identity fields.
        if ($runner->isIdentityLocked()) {
            $validator = Validator::make($request->all(), [
                'phone_country_code' => ['required', 'string', 'max:8', 'regex:/\A\+[0-9]{1,6}\z/'],
                'phone' => ['required', 'string', 'max:32', IdentityValidationService::phoneRule($dialCode)],
                'country_of_residence' => ['nullable', 'string', Rule::in($validCountries)],
                'team_name' => ['nullable', 'string', 'max:120'],
            ]);

            if ($validator->fails()) {
                return redirect()->route('runner.account', $parameters)
                    ->withErrors($validator)
                    ->withInput($request->only(['phone_country_code', 'phone', 'country_of_residence', 'team_name']));
            }

            $data = $validator->validated();
            $runner->update([
                'phone_country_code' => $data['phone_country_code'],
                'phone' => IdentityValidationService::normalizePhone($data['phone_country_code'], $data['phone']),
                'country_of_residence' => isset($data['country_of_residence']) ? strtoupper($data['country_of_residence']) : $runner->country_of_residence,
                'team_name' => filled($data['team_name'] ?? null) ? trim($data['team_name']) : null,
            ]);

            return $this->redirectAfterLogin($context)->with('status', __('Your runner profile has been saved.'));
        }

        $nationality = strtoupper(trim((string) $request->input('nationality', $runner->nationality ?: 'EG')));
        $idType = strtolower(trim((string) $request->input('id_type', $runner->id_type ?: 'national_id')));

        $validator = Validator::make($request->all(), [
            'first_name' => ['required', 'string', 'min:2', 'max:100'],
            'last_name' => ['required', 'string', 'min:2', 'max:100'],
            'phone_country_code' => ['nullable', 'string', 'max:8', 'regex:/\A\+[0-9]{1,6}\z/'],
            'phone' => ['required', 'string', 'max:32', IdentityValidationService::phoneRule($dialCode)],
            'nationality' => ['nullable', 'string', Rule::in($validCountries)],
            'country_of_residence' => ['nullable', 'string', Rule::in($validCountries)],
            'id_type' => ['nullable', Rule::in(['national_id', 'passport'])],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before:today'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'id_number' => [Rule::requiredIf($runner->savedIdNumber() === null), 'nullable', 'string', 'max:100',
                ...($request->filled('id_number') ? [IdentityValidationService::idNumberRule($nationality, $idType)] : [])],
            'team_name' => ['nullable', 'string', 'max:120'],
        ], [], ['id_number' => __('National ID / Passport')]);

        if ($validator->fails()) {
            return redirect()->route('runner.account', $parameters)
                ->withErrors($validator)
                ->withInput($request->except(['id_number']));
        }

        $details = $validator->validated();
        $code = $details['phone_country_code'] ?? ($runner->phone_country_code ?: '+20');
        $details['phone_country_code'] = $code;
        $details['phone'] = IdentityValidationService::normalizePhone($code, $details['phone']);
        $details['nationality'] = strtoupper($details['nationality'] ?? ($runner->nationality ?: 'EG'));
        $details['country_of_residence'] = strtoupper($details['country_of_residence'] ?? ($runner->country_of_residence ?: $details['nationality']));
        $details['id_type'] = $details['id_type'] ?? ($runner->id_type ?: 'national_id');

        if (blank($details['id_number'] ?? null)) {
            unset($details['id_number']);
        } else {
            $details['id_number'] = IdentityValidationService::normalizeIdNumber($details['id_number']);
        }

        if ($runner->identity_locked_at === null && filled($details['id_number'] ?? $runner->savedIdNumber())) {
            $details['identity_locked_at'] = now();
        }

        $runner->update($details);

        return $this->redirectAfterLogin($context)->with('status', __('Your runner profile has been saved.'));
    }

    public function requestIdentityCorrection(Request $request): RedirectResponse
    {
        $context = $this->eventContext($request->all());
        $parameters = $this->contextParameters($context);
        $runner = Auth::guard('runner')->user();
        if (! $runner) {
            return redirect()->route('runner.login', $parameters);
        }

        $validated = $request->validate([
            'field_name' => ['required', Rule::in(IdentityCorrectionRequest::ALLOWED_FIELDS)],
            'requested_value' => ['required', 'string', 'min:1', 'max:150'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $field = $validated['field_name'];
        $currentValue = match ($field) {
            'birth_date' => $runner->birth_date?->toDateString(),
            'id_number' => $runner->savedIdNumber(),
            default => (string) ($runner->getAttribute($field) ?? ''),
        };

        IdentityCorrectionRequest::create([
            'runner_account_id' => $runner->id,
            'field_name' => $field,
            'current_value' => $currentValue,
            'requested_value' => trim($validated['requested_value']),
            'reason' => trim($validated['reason']),
            'status' => 'pending',
        ]);

        return redirect()->route('runner.account', $parameters)
            ->with('status', __('Your identity correction request has been submitted for admin review.'));
    }

    public function registrationDetails(): JsonResponse
    {
        $runner = Auth::guard('runner')->user();
        abort_unless($runner?->hasCompleteProfile(), 403);

        return response()->json([
            'firstName' => $runner->first_name,
            'lastName' => $runner->last_name,
            'email' => $runner->email,
            'phoneCountryCode' => $runner->phone_country_code ?: '+20',
            'phone' => $runner->phone,
            'nationality' => $runner->nationality ?: 'EG',
            'countryOfResidence' => $runner->country_of_residence ?: ($runner->nationality ?: 'EG'),
            'birthDate' => $runner->birth_date->toDateString(),
            'gender' => $runner->gender,
            'idType' => $runner->id_type ?: 'national_id',
            'idNumber' => $runner->savedIdNumber(),
            'maskedIdNumber' => $runner->maskedIdNumber(),
            'identityLocked' => $runner->isIdentityLocked(),
            'teamName' => $runner->team_name,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function logout(Request $request): RedirectResponse
    {
        $context = $this->eventContext($request->all());
        Auth::guard('runner')->logout();
        $request->session()->regenerate(true);

        return redirect()->to($this->registrationUrl($context) ?? route('home'));
    }

    private function sendVerificationEmailTo(RunnerAccount $runner, array $context): void
    {
        $verificationUrl = URL::temporarySignedRoute(
            'runner.verification.verify',
            now()->addMinutes(60),
            [
                'id' => $runner->id,
                'hash' => sha1($runner->email),
                ...$this->contextParameters($context),
            ]
        );

        try {
            Mail::to($runner->email)->send(new RunnerVerifyEmailMail($verificationUrl, (string) $runner->first_name));
        } catch (Throwable $exception) {
            Log::warning('Runner verification email could not be delivered.', ['exception' => $exception::class]);
        }
    }

    private function authPage(array $context, ?RunnerEmailChallenge $challenge = null): Response
    {
        return response()->view('site.runner.auth', [
            ...$context,
            'returnUrl' => $this->registrationUrl($context, guest: true),
            'challengeEmail' => $challenge
                ? Str::substr($challenge->email, 0, 1).'•••@'.Str::afterLast($challenge->email, '@')
                : null,
            'challengeExpiresAt' => $challenge?->expires_at,
            'resendAt' => $challenge?->resend_at,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function redirectAfterLogin(array $context): RedirectResponse
    {
        $runner = Auth::guard('runner')->user();
        if (! $runner?->hasCompleteProfile()) {
            return redirect()->route('runner.account', $this->contextParameters($context));
        }

        return redirect()->to($this->registrationUrl($context) ?? route('runner.account'));
    }

    private function registrationUrl(array $context, bool $guest = false): ?string
    {
        $params = array_filter([
            'race' => $context['raceSlug'],
            'kit' => $context['kit'],
            'guest' => $guest ? 1 : null,
        ]);

        if ($context['event']) {
            return route('events.register', ['event' => $context['eventSlug'], ...$params]);
        }

        return $context['returnToRegistration'] ? route('register', $params) : null;
    }

    private function challengeContext(RunnerEmailChallenge $challenge): array
    {
        return $this->eventContext([
            'event' => $challenge->event_slug,
            'race' => $challenge->race_slug,
            'kit' => $challenge->kit,
            'return' => $challenge->return_to_registration ? 'registration' : null,
        ]);
    }

    private function eventContext(array $input): array
    {
        $event = null;
        $slug = $input['event'] ?? null;
        if (is_string($slug) && strlen($slug) <= 200 && $slug !== '') {
            $event = Event::query()->where('slug', $slug)
                ->where('is_published', true)->where('registration_enabled', true)->first();
        }

        $eventSlug = $event?->slug;
        $raceSlug = null;
        $race = $input['race'] ?? null;
        if ($event && is_string($race) && strlen($race) <= 120) {
            $raceSlug = $event->races()->where('is_active', true)->where('slug', $race)->value('slug');
        }

        $returnToRegistration = ($input['return'] ?? null) === 'registration';
        $kit = $input['kit'] ?? null;
        $kit = is_string($kit) && strlen($kit) <= 60 ? $kit : null;

        return compact('event', 'eventSlug', 'raceSlug', 'returnToRegistration', 'kit');
    }

    private function contextParameters(array $context): array
    {
        return array_filter([
            'event' => $context['eventSlug'],
            'race' => $context['raceSlug'],
            'kit' => $context['kit'],
            'return' => $context['returnToRegistration'] ? 'registration' : null,
        ]);
    }

    private function sessionKey(Request $request): string
    {
        return $this->digest('session', $request->session()->getId());
    }

    private function codeHash(string $sessionKey, string $code): string
    {
        return $this->digest('code', $sessionKey."\0".$code);
    }

    private function digest(string $purpose, string $value): string
    {
        return hash_hmac('sha256', "runner:{$purpose}\0".$value, Crypt::getKey());
    }
}
