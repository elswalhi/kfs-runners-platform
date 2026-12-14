<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventInvitation;
use App\Models\Race;
use App\Models\RaceKitPrice;
use App\Models\Registration;
use App\Services\RegistrationEmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function eventAndRace(): array
    {
        $event = Event::create(['title' => 'Invitation Event', 'slug' => 'invitation-event', 'event_year' => 2026, 'is_current' => true, 'registration_enabled' => true, 'is_published' => true]);
        $event->forceFill(['invitation_required' => true])->save();
        $race = Race::create(['name' => 'Invitation Run', 'slug' => 'invite-run', 'event_id' => $event->id, 'distance_label' => '5 KM', 'category_type' => 'individual', 'is_active' => true, 'bib_number_start' => 500, 'next_bib_number' => 500]);
        RaceKitPrice::create(['race_id' => $race->id, 'kit_type' => 'basic', 'price' => 350, 'currency' => 'EGP', 'is_active' => true]);
        return [$event, $race];
    }

    private function payload(string $event): array
    {
        return ['event' => $event, 'race' => 'invite-run', 'kit' => 'basic', 'firstName' => 'Test', 'lastName' => 'Runner', 'email' => 'runner@example.test', 'phone' => '01012345678', 'birthDate' => '1990-01-01', 'gender' => 'male', 'idNumber' => '123456789', 'terms' => '1'];
    }

    public function test_invitation_is_required_event_scoped_free_and_single_use(): void
    {
        [$event] = $this->eventAndRace();
        $token = str_repeat('a', 64);
        $invitation = EventInvitation::create(['event_id' => $event->id, 'token_hash' => hash('sha256', $token)]);
        $payload = $this->payload($event->slug);
        $this->postJson('/api/registrations', $payload)->assertUnprocessable();
        $this->assertNull($invitation->fresh()->used_at);
        $this->mock(RegistrationEmailService::class)->shouldReceive('sendRegistration')->once()->andReturnTrue();
        $this->postJson('/api/registrations', $payload + ['invitation_token' => $token])->assertCreated()->assertJsonPath('data.amount', 0);
        $this->assertNotNull($invitation->fresh()->used_at);
        $this->assertNotNull($invitation->fresh()->registration_id);
        $this->assertDatabaseHas('registrations', ['id' => $invitation->fresh()->registration_id, 'amount' => 0, 'payment_status' => 'paid', 'status' => 'confirmed']);
        $this->postJson('/api/registrations', $payload + ['invitation_token' => $token])->assertUnprocessable();
        $this->assertSame(1, Registration::count());
    }

    public function test_wrong_event_and_revoked_invitation_do_not_register(): void
    {
        [$event] = $this->eventAndRace();
        $other = Event::create(['title' => 'Other', 'slug' => 'other', 'event_year' => 2026]);
        $token = str_repeat('b', 64);
        EventInvitation::create(['event_id' => $other->id, 'token_hash' => hash('sha256', $token)]);
        $this->postJson('/api/registrations', $this->payload($event->slug) + ['invitation_token' => $token])->assertUnprocessable();
        $revoked = str_repeat('c', 64);
        EventInvitation::create(['event_id' => $event->id, 'token_hash' => hash('sha256', $revoked), 'revoked_at' => now()]);
        $this->postJson('/api/registrations', $this->payload($event->slug) + ['invitation_token' => $revoked])->assertUnprocessable();
        $this->assertSame(0, Registration::count());
    }

    public function test_registration_remains_successful_if_confirmation_preparation_fails(): void
    {
        [$event] = $this->eventAndRace();
        $token = str_repeat('e', 64);
        $invitation = EventInvitation::create(['event_id' => $event->id, 'token_hash' => hash('sha256', $token)]);
        $this->mock(RegistrationEmailService::class)->shouldReceive('sendRegistration')->once()->andThrow(new \RuntimeException('mail unavailable'));
        $this->postJson('/api/registrations', $this->payload($event->slug) + ['invitation_token' => $token])->assertCreated();
        $this->assertNotNull($invitation->fresh()->used_at);
        $this->assertDatabaseHas('registrations', ['id' => $invitation->fresh()->registration_id, 'payment_status' => 'paid']);
    }

    public function test_invitation_event_rejects_group_registration_even_with_a_valid_invite(): void
    {
        [$event] = $this->eventAndRace();
        $token = str_repeat('d', 64);
        $invite = EventInvitation::create(['event_id' => $event->id, 'token_hash' => hash('sha256', $token)]);
        $runner = ['firstName' => 'Test', 'lastName' => 'Runner', 'birthDate' => '1990-01-01', 'gender' => 'male', 'idNumber' => '123456789', 'race' => 'invite-run', 'kit' => 'basic'];
        $payload = ['event' => $event->slug, 'buyerFirstName' => 'Test', 'buyerLastName' => 'Buyer', 'buyerEmail' => 'buyer@example.test', 'buyerPhone' => '01012345678', 'runners' => [$runner, $runner], 'invitation_token' => $token, 'terms' => '1'];
        $this->postJson('/api/registrations', $payload)->assertUnprocessable();
        $this->assertNull($invite->fresh()->used_at);
        $this->assertSame(0, Registration::count());
    }

    public function test_existing_free_promo_registration_without_invitation_still_works(): void
    {
        [$event] = $this->eventAndRace();
        $event->forceFill(['invitation_required' => false])->save();
        \App\Models\PromoCode::create(['code' => 'FREE100', 'discount_type' => 'percentage', 'discount_value' => 100, 'times_used' => 0, 'is_active' => true]);
        $this->mock(RegistrationEmailService::class)->shouldReceive('sendRegistration')->once()->andReturnTrue();
        $this->postJson('/api/registrations', $this->payload($event->slug) + ['promoCode' => 'FREE100'])->assertCreated()->assertJsonPath('data.amount', 0);
        $this->assertDatabaseHas('payments', ['provider' => 'promo_code', 'amount' => 0, 'status' => 'paid']);
    }

    public function test_omitting_event_cannot_bypass_race_invitation_requirement(): void
    {
        [$event] = $this->eventAndRace();
        Event::query()->update(['is_current' => false, 'is_default' => false]);
        $payload = $this->payload($event->slug);
        unset($payload['event']);
        $this->postJson('/api/registrations', $payload)->assertUnprocessable();
        $this->assertSame(0, Registration::count());
    }

    public function test_legacy_race_without_event_can_still_register(): void
    {
        [$event, $race] = $this->eventAndRace();
        $race->forceFill(['event_id' => null])->save();
        Event::query()->update(['is_current' => false, 'is_default' => false]);
        \App\Models\PromoCode::create(['code' => 'FREE100', 'discount_type' => 'percentage', 'discount_value' => 100, 'times_used' => 0, 'is_active' => true]);
        $payload = $this->payload($event->slug);
        unset($payload['event']);
        $this->mock(RegistrationEmailService::class)->shouldReceive('sendRegistration')->once()->andReturnTrue();
        $this->postJson('/api/registrations', $payload + ['promoCode' => 'FREE100'])->assertCreated();
    }
}
