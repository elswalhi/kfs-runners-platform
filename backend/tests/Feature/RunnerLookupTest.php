<?php

namespace Tests\Feature;

use App\Mail\RunnerDataShareCodeMail;
use App\Models\Event;
use App\Models\Race;
use App\Models\RaceKitPrice;
use App\Models\Registration;
use App\Models\RunnerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RunnerLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_lookup_links_account_without_otp_and_never_exposes_raw_pii(): void
    {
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

        // Missing email returns found=false cleanly
        $this->postJson(route('runner.lookup.direct'), ['email' => 'missing@example.com'])
            ->assertOk()
            ->assertJson(['found' => false]);

        // Existing email returns safe display data + opaque encrypted linkedToken (NO raw ID / DOB / phone!)
        $res = $this->postJson(route('runner.lookup.direct'), ['email' => 'friend@example.com'])
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('runner.firstName', 'Youssef')
            ->assertJsonPath('runner.lastName', 'Kamal')
            ->assertJsonMissingPath('runner.idNumber')
            ->assertJsonMissingPath('runner.birthDate')
            ->assertJsonMissingPath('runner.phone');

        $token = $res->json('runner.linkedToken');
        $this->assertNotEmpty($token);

        // Submit group registration using linkedRunnerToken for Runner #2 on a free open event
        $event = Event::create([
            'title' => 'Free Group Test',
            'slug' => 'free-group-test',
            'event_year' => 2027,
            'is_published' => true,
            'is_current' => true,
            'registration_enabled' => true,
            'free_registration' => true,
        ]);
        $race = Race::create([
            'event_id' => $event->id,
            'name' => '10K',
            'slug' => '10k-group',
            'distance_label' => '10 KM',
            'is_active' => true,
        ]);
        RaceKitPrice::create([
            'race_id' => $race->id,
            'kit_type' => 'basic',
            'label' => 'Basic Kit',
            'requires_shirt' => false,
            'price' => 0,
            'currency' => 'EGP',
            'is_active' => true,
        ]);

        $this->postJson('/api/registrations', [
            'event' => $event->slug,
            'terms' => '1',
            'buyerFirstName' => 'Main',
            'buyerLastName' => 'Buyer',
            'buyerEmail' => 'buyer@example.com',
            'buyerPhone' => '01099887766',
            'runners' => [
                [
                    'firstName' => 'Main',
                    'lastName' => 'Buyer',
                    'email' => 'buyer@example.com',
                    'phone' => '01099887766',
                    'birthDate' => '1992-01-01',
                    'gender' => 'male',
                    'idNumber' => '29201011234567',
                    'race' => $race->slug,
                    'kit' => 'basic',
                ],
                [
                    'linkedRunnerToken' => $token,
                    'race' => $race->slug,
                    'kit' => 'basic',
                ],
            ],
        ])->assertCreated();

        $saved = Registration::where('first_name', 'Youssef')->firstOrFail();
        $this->assertSame('Kamal', $saved->last_name);
        $this->assertSame('29406151234567', $saved->decryptedIdNumber());
        $this->assertSame('1994-06-15', $saved->birth_date->toDateString());
        $this->assertSame('male', $saved->gender);
    }

    public function test_lookup_prevents_enumeration_and_requires_consent_code(): void
    {
        Mail::fake();

        RunnerAccount::create([
            'email' => 'friend2@example.com',
            'email_verified_at' => now(),
            'first_name' => 'Youssef',
            'last_name' => 'Kamal',
            'phone' => '01012345678',
            'birth_date' => '1994-06-15',
            'gender' => 'male',
            'id_number' => '29406151234567',
        ]);

        $this->postJson(route('runner.lookup.send-code'), ['email' => 'nobody@example.com'])
            ->assertOk()->assertJson(['sent' => true]);
        Mail::assertNothingSent();

        $this->postJson(route('runner.lookup.send-code'), ['email' => 'friend2@example.com'])
            ->assertOk()->assertJson(['sent' => true]);

        $capturedCode = null;
        Mail::assertSent(RunnerDataShareCodeMail::class, function (RunnerDataShareCodeMail $mail) use (&$capturedCode) {
            $capturedCode = $mail->code;

            return $mail->hasTo('friend2@example.com') && strlen($mail->code) === 6;
        });

        $this->postJson(route('runner.lookup.verify'), [
            'email' => 'friend2@example.com',
            'code' => $capturedCode,
        ])->assertOk()->assertJsonPath('runner.firstName', 'Youssef');
    }
}
