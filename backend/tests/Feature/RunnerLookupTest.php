<?php

namespace Tests\Feature;

use App\Mail\RunnerDataShareCodeMail;
use App\Models\RunnerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RunnerLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_lookup_prevents_enumeration_and_requires_consent_code(): void
    {
        Mail::fake();

        $runner = RunnerAccount::create([
            'email' => 'friend@example.com',
            'email_verified_at' => now(),
            'first_name' => 'Youssef',
            'last_name' => 'Kamal',
            'phone' => '01012345678',
            'birth_date' => '1994-06-15',
            'gender' => 'male',
            'id_number' => '29406151234567',
        ]);
        $this->assertTrue($runner->hasCompleteProfile());

        // Start a persistent session like a browser visiting /register
        $this->withSession(['_init' => true]);

        // Non-existent email returns identical generic message and sends no mail
        $unknown = $this->postJson(route('runner.lookup.send-code'), ['email' => 'nobody@example.com']);
        $unknown->assertOk()->assertJson(['sent' => true]);
        Mail::assertNothingSent();

        // Real registered runner receives 6-digit consent code
        $this->postJson(route('runner.lookup.send-code'), ['email' => 'friend@example.com'])
            ->assertOk()
            ->assertJson(['sent' => true]);

        $capturedCode = null;
        Mail::assertSent(RunnerDataShareCodeMail::class, function (RunnerDataShareCodeMail $mail) use (&$capturedCode) {
            $capturedCode = $mail->code;

            return $mail->hasTo('friend@example.com') && strlen($mail->code) === 6;
        });
        $this->assertNotNull($capturedCode);

        // Wrong code fails
        $this->postJson(route('runner.lookup.verify'), [
            'email' => 'friend@example.com',
            'code' => '000000' === $capturedCode ? '111111' : '000000',
        ])->assertStatus(422);

        // Correct code returns runner profile details once
        $ok = $this->postJson(route('runner.lookup.verify'), [
            'email' => 'friend@example.com',
            'code' => $capturedCode,
        ]);
        $this->assertSame(200, $ok->status(), 'Verify response: ' . $ok->getContent());
        $ok->assertOk()
            ->assertJsonPath('runner.firstName', 'Youssef')
            ->assertJsonPath('runner.lastName', 'Kamal')
            ->assertJsonPath('runner.birthDate', '1994-06-15')
            ->assertJsonPath('runner.gender', 'male')
            ->assertJsonPath('runner.idNumber', '29406151234567');

        // Reusing the same code fails (one-time)
        $this->postJson(route('runner.lookup.verify'), [
            'email' => 'friend@example.com',
            'code' => $capturedCode,
        ])->assertStatus(422);
    }
}
