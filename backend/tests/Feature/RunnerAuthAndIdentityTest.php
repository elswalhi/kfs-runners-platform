<?php

namespace Tests\Feature;

use App\Mail\RunnerResetPasswordMail;
use App\Mail\RunnerVerifyEmailMail;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\IdentityCorrectionRequest;
use App\Models\Race;
use App\Models\RunnerAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RunnerAuthAndIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_egyptian_signup_validates_national_id_and_creates_locked_account(): void
    {
        Mail::fake();

        // Invalid Egyptian National ID fails
        $bad = $this->post(route('runner.signup.store'), [
            'first_name' => 'Ahmed',
            'last_name' => 'Hassan',
            'email' => 'ahmed.bad@example.com',
            'phone_country_code' => '+20',
            'phone' => '01012345678',
            'nationality' => 'EG',
            'country_of_residence' => 'EG',
            'gender' => 'male',
            'birth_date' => '1995-05-10',
            'id_type' => 'national_id',
            'id_number' => '12345',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ]);
        $bad->assertSessionHasErrors('id_number');
        $this->assertDatabaseMissing('runner_accounts', ['email' => 'ahmed.bad@example.com']);

        // Valid Egyptian National ID succeeds and sends verification email
        $ok = $this->post(route('runner.signup.store'), [
            'first_name' => 'Ahmed',
            'last_name' => 'Hassan',
            'email' => 'ahmed@example.com',
            'phone_country_code' => '+20',
            'phone' => '01012345678',
            'nationality' => 'EG',
            'country_of_residence' => 'EG',
            'gender' => 'male',
            'birth_date' => '1995-05-10',
            'id_type' => 'national_id',
            'id_number' => '29505101234567',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ]);
        $ok->assertRedirect(route('runner.verification.notice'));

        $runner = RunnerAccount::where('email', 'ahmed@example.com')->firstOrFail();
        $this->assertTrue($runner->hasPassword());
        $this->assertNotNull($runner->identity_locked_at);
        $this->assertNull($runner->email_verified_at);
        $this->assertSame('29505101234567', $runner->savedIdNumber());
        $this->assertStringContainsString('4567', (string) $runner->maskedIdNumber());
        $this->assertStringNotContainsString('2950510123', (string) $runner->maskedIdNumber());
        Mail::assertSent(RunnerVerifyEmailMail::class);
    }

    public function test_international_signup_accepts_passport_and_non_egyptian_phone(): void
    {
        Mail::fake();

        $res = $this->post(route('runner.signup.store'), [
            'first_name' => 'Sarah',
            'last_name' => 'Miller',
            'email' => 'sarah@example.com',
            'phone_country_code' => '+44',
            'phone' => '7911123456',
            'nationality' => 'GB',
            'country_of_residence' => 'AE',
            'gender' => 'female',
            'birth_date' => '1991-09-20',
            'id_type' => 'passport',
            'id_number' => 'AB1234567',
            'password' => 'RunnerPass99',
            'password_confirmation' => 'RunnerPass99',
        ]);

        $res->assertRedirect(route('runner.verification.notice'));
        $runner = RunnerAccount::where('email', 'sarah@example.com')->firstOrFail();
        $this->assertSame('GB', $runner->nationality);
        $this->assertSame('AE', $runner->country_of_residence);
        $this->assertSame('passport', $runner->id_type);
        $this->assertSame('+44', $runner->phone_country_code);
    }

    public function test_email_verification_and_redirect_restoration_to_event(): void
    {
        $event = Event::create([
            'title' => 'Winter Marathon',
            'slug' => 'winter-marathon',
            'event_year' => 2027,
            'is_published' => true,
            'registration_enabled' => true,
        ]);
        $race = Race::create([
            'event_id' => $event->id,
            'name' => 'Half Marathon',
            'slug' => 'half-21k',
            'distance_label' => '21 KM',
            'is_active' => true,
        ]);

        $runner = RunnerAccount::create([
            'email' => 'verifyme@example.com',
            'password' => 'SecretPass123',
            'first_name' => 'Omar',
            'last_name' => 'Ali',
            'phone_country_code' => '+20',
            'phone' => '01099887766',
            'nationality' => 'EG',
            'country_of_residence' => 'EG',
            'gender' => 'male',
            'birth_date' => '1993-02-01',
            'id_type' => 'national_id',
            'id_number' => '29302011234567',
            'identity_locked_at' => now(),
            'email_verified_at' => null,
        ]);

        $signedUrl = URL::temporarySignedRoute('runner.verification.verify', now()->addMinutes(30), [
            'id' => $runner->id,
            'hash' => sha1($runner->email),
            'event' => $event->slug,
            'race' => $race->slug,
            'kit' => 'full',
        ]);

        $response = $this->get($signedUrl);
        $response->assertRedirect(route('events.register', [
            'event' => $event->slug,
            'race' => $race->slug,
            'kit' => 'full',
        ]));

        $this->assertNotNull($runner->fresh()->email_verified_at);
        $this->assertAuthenticatedAs($runner, 'runner');
    }

    public function test_password_login_and_otp_account_password_setup(): void
    {
        // OTP-only account tries password login -> gets helpful message
        $otpRunner = RunnerAccount::create([
            'email' => 'otp@example.com',
            'email_verified_at' => now(),
            'first_name' => 'Tarek',
            'last_name' => 'Saeed',
            'phone' => '01011223344',
            'birth_date' => '1990-01-01',
            'gender' => 'male',
            'id_number' => '29001011234567',
        ]);

        $res = $this->post(route('runner.login.password'), [
            'email' => 'otp@example.com',
            'password' => 'anything123',
        ]);
        $res->assertSessionHasErrors('email');

        // OTP runner sets a password from account page
        $this->actingAs($otpRunner, 'runner')
            ->put(route('runner.password.set'), [
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertRedirect(route('runner.account'));

        $this->assertTrue(Hash::check('NewPassword123', $otpRunner->fresh()->password));
    }

    public function test_forgot_and_reset_password_flow(): void
    {
        Mail::fake();

        $runner = RunnerAccount::create([
            'email' => 'reset@example.com',
            'email_verified_at' => now(),
            'password' => 'OldPassword123',
            'first_name' => 'Mona',
            'last_name' => 'Adel',
            'phone' => '01022334455',
            'birth_date' => '1996-04-12',
            'gender' => 'female',
            'id_number' => '29604121234567',
            'identity_locked_at' => now(),
        ]);

        $this->post(route('runner.password.email'), ['email' => 'reset@example.com'])
            ->assertSessionHas('status');
        Mail::assertSent(RunnerResetPasswordMail::class);

        $token = Password::broker('runners')->createToken($runner);

        $this->post(route('runner.password.update'), [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'BrandNewPass99',
            'password_confirmation' => 'BrandNewPass99',
        ])->assertRedirect(route('runner.login', ['mode' => 'password']));

        $this->assertTrue(Hash::check('BrandNewPass99', $runner->fresh()->password));
    }

    public function test_locked_identity_fields_cannot_be_tampered_by_runner_and_admin_correction_is_audited(): void
    {
        $runner = RunnerAccount::create([
            'email' => 'locked@example.com',
            'email_verified_at' => now(),
            'password' => 'SecretPass123',
            'first_name' => 'Karim',
            'last_name' => 'Youssef',
            'phone_country_code' => '+20',
            'phone' => '01012345678',
            'nationality' => 'EG',
            'country_of_residence' => 'EG',
            'gender' => 'male',
            'birth_date' => '1992-07-07',
            'id_type' => 'national_id',
            'id_number' => '29207071234567',
            'identity_locked_at' => now(),
        ]);

        // Attempt to tamper with locked fields
        $this->actingAs($runner, 'runner')
            ->patch(route('runner.profile.update'), [
                'first_name' => 'Hacker',
                'last_name' => 'Changed',
                'nationality' => 'US',
                'gender' => 'female',
                'birth_date' => '2000-01-01',
                'id_number' => '29901011234567',
                'phone_country_code' => '+20',
                'phone' => '01055556666',
                'country_of_residence' => 'SA',
                'team_name' => 'KFS Club',
            ])
            ->assertRedirect();

        $runner->refresh();
        $this->assertSame('Karim', $runner->first_name);
        $this->assertSame('Youssef', $runner->last_name);
        $this->assertSame('EG', $runner->nationality);
        $this->assertSame('male', $runner->gender);
        $this->assertSame('29207071234567', $runner->savedIdNumber());
        // Editable fields updated
        $this->assertSame('01055556666', $runner->phone);
        $this->assertSame('SA', $runner->country_of_residence);
        $this->assertSame('KFS Club', $runner->team_name);

        // Runner submits correction request
        $this->actingAs($runner, 'runner')
            ->post(route('runner.identity-correction.store'), [
                'field_name' => 'first_name',
                'requested_value' => 'Kareem',
                'reason' => 'Spelling mistake on passport',
            ])
            ->assertRedirect(route('runner.account'));

        $corr = IdentityCorrectionRequest::firstOrFail();
        $this->assertSame('pending', $corr->status);

        // Non-admin cannot access correction review
        $volunteer = User::factory()->create(['role' => 'volunteer']);
        $this->actingAs($volunteer)
            ->get(route('admin.identity-corrections.index'))
            ->assertForbidden();

        // Admin approves correction and audit log is recorded
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('admin.identity-corrections.review', $corr), [
                'decision' => 'approved',
                'review_notes' => 'Verified against ID document.',
            ])
            ->assertRedirect();

        $this->assertSame('Kareem', $runner->fresh()->first_name);
        $this->assertSame('approved', $corr->fresh()->status);
        $this->assertSame(1, AuditLog::where('action', 'identity_correction.approved')->count());
    }
}
