<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class EventInvitationAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_generated_tokens_remain_available_if_rendering_fails(): void
    {
        $event = Event::create(['title' => 'Free Race', 'slug' => 'free-race', 'event_year' => 2026]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(route('admin.events.invitations.store', $event), ['count' => 1])->assertRedirect();
        $created = session('generated_invitations.'.$event->id);
        View::composer('admin.events.invitations-generated', fn () => throw new \RuntimeException('Simulated rendering failure'));
        $this->withoutExceptionHandling();
        try {
            $this->get(route('admin.events.invitations.generated', $event));
            $this->fail('Expected the view to fail.');
        } catch (\Throwable $exception) {
            $this->assertStringContainsString('Simulated rendering failure', $exception->getMessage());
        }
        $this->assertSame($created, session('generated_invitations.'.$event->id));
    }

    public function test_disabling_invitations_requires_nonzero_active_prices(): void
    {
        $event = Event::create(['title' => 'Free Race', 'slug' => 'free-race', 'event_year' => 2026, 'invitation_required' => true]);
        $race = $event->races()->create(['name' => 'Test', 'slug' => 'test', 'distance_label' => '5 KM', 'is_active' => true]);
        $price = $race->kitPrices()->create(['kit_type' => 'basic', 'price' => 0, 'currency' => 'EGP', 'is_active' => true]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->put(route('admin.events.settings.update', $event), ['invitation_required' => 0])->assertSessionHasErrors('invitation_required');
        $this->assertTrue($event->fresh()->invitation_required);
        $price->update(['price' => 50]);
        $this->put(route('admin.events.settings.update', $event), ['invitation_required' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($event->fresh()->invitation_required);
    }

    public function test_admin_generates_single_use_links_and_can_revoke_unused_invitations(): void
    {
        $event = Event::create(['title' => 'Free Race', 'slug' => 'free-race', 'event_year' => 2026]);
        $this->assertFalse($event->fresh()->invitation_required);
        $this->post(route('admin.events.invitations.store', $event), ['count' => 2])->assertRedirect();
        $this->assertDatabaseCount('event_invitations', 0);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->put(route('admin.events.settings.update', $event), ['invitation_required' => 1])->assertRedirect();
        $this->assertTrue($event->fresh()->invitation_required);
        $this->post(route('admin.events.invitations.store', $event), ['count' => 2])->assertRedirect(route('admin.events.invitations.generated', $event));
        $this->assertDatabaseCount('event_invitations', 2);
        $created = session('generated_invitations.'.$event->id);
        $this->assertCount(2, $created);
        $this->assertSame(hash('sha256', $created[0]['token']), EventInvitation::findOrFail($created[0]['id'])->token_hash);
        $this->get(route('admin.events.invitations.generated', $event))->assertOk()->assertSee('data:image/png;base64,')->assertSee($created[0]['token']);
        $this->get(route('admin.events.invitations.generated', $event))->assertRedirect(route('admin.events.invitations.index', $event));
        $invitation = EventInvitation::firstOrFail();
        $this->patch(route('admin.events.invitations.revoke', [$event, $invitation]))->assertRedirect();
        $this->assertNotNull($invitation->fresh()->revoked_at);
        $this->patch(route('admin.events.invitations.revoke', [$event, $invitation]))->assertStatus(422);
    }
}
