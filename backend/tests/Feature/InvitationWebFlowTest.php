<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventInvitation;
use App\Models\Race;
use App\Models\RaceKitPrice;
use App\Services\RegistrationEmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvitationWebFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_scan_guest_and_register_preserve_one_time_invite_without_exposing_token(): void
    {
        $event = Event::create(['title' => 'Free event', 'slug' => 'free-event', 'event_year' => 2026, 'is_current' => true, 'registration_enabled' => true, 'is_published' => true, 'invitation_required' => true]);
        $race = Race::create(['name' => 'Free Run', 'slug' => 'free-run', 'event_id' => $event->id, 'distance_label' => '5 KM', 'category_type' => 'individual', 'is_active' => true, 'bib_number_start' => 500, 'next_bib_number' => 500]);
        RaceKitPrice::create(['race_id' => $race->id, 'kit_type' => 'basic', 'price' => 350, 'currency' => 'EGP', 'is_active' => true]);
        $token = str_repeat('a', 64);
        $invite = EventInvitation::create(['event_id' => $event->id, 'token_hash' => hash('sha256', $token)]);
        $this->get(route('events.register', ['event' => $event->slug, 'invite' => $token]))->assertRedirect(route('events.register', $event->slug))->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertNull($invite->fresh()->used_at);
        $this->get(route('events.register', $event->slug))->assertOk()->assertSee('Continue as guest')->assertDontSee($token);
        $response = $this->get(route('events.register', ['event' => $event->slug, 'guest' => 1]));
        $response->assertOk()->assertSee('Complete free registration')->assertDontSee('<button type="button" class="kfs-add-ticket-btn"', false)->assertDontSee($token)->assertSee('"basic_price":0', false)->assertSee('"full_available":false', false)->assertSee('"basic_available":true', false);
        $this->mock(RegistrationEmailService::class)->shouldReceive('sendRegistration')->once()->andReturnTrue();
        $data = ['event' => $event->slug, 'race' => $race->slug, 'kit' => 'basic', 'firstName' => 'Test', 'lastName' => 'Runner', 'email' => 'runner@example.test', 'phone' => '01012345678', 'birthDate' => '1990-01-01', 'gender' => 'male', 'idNumber' => '123456789', 'terms' => '1'];
        $this->post(route('register.store'), $data)->assertRedirect();
        $this->assertNotNull($invite->fresh()->used_at);
        $this->assertDatabaseHas('registrations', ['id' => $invite->fresh()->registration_id, 'amount' => 0, 'payment_status' => 'paid']);
        $this->get(route('events.register', ['event' => $event->slug, 'invite' => $token]))->assertRedirect();
        $this->get(route('events.register', ['event' => $event->slug, 'guest' => 1]))->assertOk()->assertSee('Invitation required')->assertDontSee('runner-form');
    }

    public function test_wrong_or_revoked_invitation_cannot_open_registration(): void
    {
        $event = Event::create(['title' => 'Invite', 'slug' => 'invite-event', 'event_year' => 2026, 'registration_enabled' => true, 'is_published' => true, 'invitation_required' => true]);
        $token = str_repeat('b', 64);
        EventInvitation::create(['event_id' => $event->id, 'token_hash' => hash('sha256', $token), 'revoked_at' => now()]);
        $this->get(route('events.register', ['event' => $event->slug, 'invite' => $token]))->assertRedirect();
        $this->get(route('events.register', $event->slug))->assertOk()->assertSee('Invitation required');
    }

    public function test_invitation_survives_otp_login_session_regeneration(): void
    {
        Mail::fake();
        $event = Event::create(['title' => 'Invite OTP', 'slug' => 'invite-otp', 'event_year' => 2026, 'registration_enabled' => true, 'is_published' => true, 'invitation_required' => true]);
        $token = str_repeat('c', 64);
        EventInvitation::create(['event_id' => $event->id, 'token_hash' => hash('sha256', $token)]);
        $this->get(route('events.register', ['event' => $event->slug, 'invite' => $token]))->assertRedirect();
        $this->post(route('runner.code.send'), ['email' => 'otp@example.test', 'event' => $event->slug, 'return' => 'registration'])->assertRedirect();
        $mail = Mail::sent(\App\Mail\RunnerSignInCodeMail::class)->first();
        $this->assertNotNull($mail);
        $code = (new \ReflectionProperty($mail, 'code'))->getValue($mail);
        $this->post(route('runner.code.verify'), ['code' => $code, 'event' => $event->slug, 'return' => 'registration'])
            ->assertRedirect()->assertSessionHas('event_invitation.'.$event->id, $token);
    }
}
