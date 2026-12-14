<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventInvitation;
use App\Services\RegistrationEmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationTestMarathonTest extends TestCase
{
    use RefreshDatabase;

    public function test_test_marathon_is_private_free_and_does_not_overwrite_existing_data(): void
    {
        $event = Event::where('slug', 'invitation-test-marathon')->firstOrFail();
        $this->assertFalse($event->is_published);
        $this->assertFalse($event->is_current);
        $this->assertFalse($event->is_default);
        $this->assertTrue($event->registration_enabled);
        $this->assertTrue($event->invitation_required);
        $race = $event->races()->with('kitPrices')->firstOrFail();
        $this->assertSame('5 KM', $race->distance_label);
        $this->assertCount(2, $race->kitPrices);
        $this->assertTrue($race->kitPrices->every(fn ($price) => (float) $price->price === 0.0 && $price->is_active));
        $event->update(['title' => 'Admin custom test event']);
        (require database_path('migrations/2026_12_14_000002_create_invitation_test_marathon.php'))->up();
        $this->assertSame('Admin custom test event', $event->fresh()->title);
        $this->assertSame(1, Event::where('slug', 'invitation-test-marathon')->count());
    }

    public function test_unpublished_test_event_can_be_registered_once_using_an_invitation(): void
    {
        $event = Event::where('slug', 'invitation-test-marathon')->firstOrFail();
        $token = str_repeat('d', 64);
        $invitation = EventInvitation::create(['event_id' => $event->id, 'token_hash' => hash('sha256', $token)]);
        $this->get(route('events.register', ['event' => $event->slug, 'invite' => $token]))->assertRedirect();
        $this->get(route('events.register', $event->slug))->assertOk()->assertSee('Complete free registration');
        $this->mock(RegistrationEmailService::class)->shouldReceive('sendRegistration')->once()->andReturnTrue();
        $this->post(route('register.store'), [
            'event' => $event->slug, 'race' => 'invitation-test-5k', 'kit' => 'basic',
            'firstName' => 'Test', 'lastName' => 'Runner', 'email' => 'test@example.test',
            'phone' => '01012345678', 'birthDate' => '1990-01-01', 'gender' => 'male',
            'idNumber' => '123456789', 'terms' => '1',
        ])->assertRedirect();
        $this->assertNotNull($invitation->fresh()->used_at);
        $this->assertDatabaseHas('registrations', ['id' => $invitation->fresh()->registration_id, 'amount' => 0, 'payment_status' => 'paid']);
        $this->get(route('events.register', ['event' => $event->slug, 'invite' => $token]))->assertRedirect();
        $this->get(route('events.register', $event->slug))->assertSee('Invitation required');
    }
}
