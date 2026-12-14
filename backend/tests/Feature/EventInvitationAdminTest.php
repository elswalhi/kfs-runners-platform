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

    public function test_kit_pickup_requires_a_paid_registration_and_is_recorded_once(): void
    {
        $event = Event::create(['title' => 'Race', 'slug' => 'race', 'event_year' => 2026]);
        $race = $event->races()->create(['name' => 'Test', 'slug' => 'test', 'distance_label' => '5 KM', 'category_type' => 'individual', 'is_active' => true]);
        $runner = \App\Models\Registration::create(['race_id' => $race->id, 'registration_code' => 'KFS-KIT', 'bib_number' => 123, 'first_name' => 'Runner', 'last_name' => 'Test', 'email' => 'runner@example.com', 'phone' => '01012345678', 'birth_date' => '1995-01-01', 'gender' => 'male', 'kit_type' => 'basic', 'payment_status' => 'pending', 'amount' => 10, 'currency' => 'EGP']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.registrations.kit-pickup', $runner))->assertSessionHasErrors();
        $runner->update(['payment_status' => 'paid']);
        $this->post(route('admin.registrations.kit-pickup', $runner))->assertSessionHasNoErrors();
        $this->assertNotNull($runner->fresh()->kit_collected_at);
        $this->assertSame($admin->id, $runner->fresh()->kit_collected_by);
        $time = $runner->fresh()->kit_collected_at;
        $this->post(route('admin.registrations.kit-pickup', $runner))->assertSessionHasErrors();
        $this->assertTrue($time->equalTo($runner->fresh()->kit_collected_at));
    }

    public function test_admin_can_create_an_invitation_event_from_event_form(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.events.store'), [
            'title' => 'Invited Run', 'slug' => 'invited-run', 'event_year' => 2027,
            'invitation_required' => 1, 'registration_enabled' => 1, 'is_current' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('events', ['slug' => 'invited-run', 'invitation_required' => true, 'registration_enabled' => true]);
    }

    public function test_bulk_qr_reminders_are_limited_to_the_selected_event(): void
    {
        config(['mail.default' => 'array']);
        \Illuminate\Support\Facades\Mail::fake();
        $first = Event::create(['title' => 'First Event', 'slug' => 'first-event', 'event_year' => 2026]);
        $second = Event::create(['title' => 'Second Event', 'slug' => 'second-event', 'event_year' => 2026]);
        foreach ([$first, $second] as $index => $event) {
            $race = $event->races()->create(['name' => 'Test', 'slug' => 'test', 'distance_label' => '5 KM', 'category_type' => 'individual', 'is_active' => true]);
            \App\Models\Registration::create(['race_id' => $race->id, 'registration_code' => 'KFS-SCOPE-'.$index, 'bib_number' => 100 + $index, 'first_name' => 'Runner', 'last_name' => 'Test', 'email' => "runner{$index}@example.com", 'phone' => '01012345678', 'birth_date' => '1995-01-01', 'gender' => 'male', 'kit_type' => 'basic', 'payment_status' => 'paid', 'amount' => 10, 'currency' => 'EGP']);
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.registrations.send-qr-reminders'), ['event_id' => $first->id])->assertRedirect();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RunnerQrMail::class, 1);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RunnerQrMail::class, fn ($mail) => $mail->hasTo('runner0@example.com'));
        \Illuminate\Support\Facades\Mail::assertNotSent(\App\Mail\RunnerQrMail::class, fn ($mail) => $mail->hasTo('runner1@example.com'));
    }

    public function test_bulk_qr_reminders_are_limited_to_selected_runners(): void
    {
        config(['mail.default' => 'array']);
        \Illuminate\Support\Facades\Mail::fake();
        $event = Event::create(['title' => 'Race', 'slug' => 'race', 'event_year' => 2026]);
        $race = $event->races()->create(['name' => 'Test', 'slug' => 'test', 'distance_label' => '5 KM', 'category_type' => 'individual', 'is_active' => true]);
        $runners = collect(range(0, 1))->map(fn ($i) => \App\Models\Registration::create(['race_id' => $race->id, 'registration_code' => 'KFS-SELECT-'.$i, 'bib_number' => 100 + $i, 'first_name' => 'Runner', 'last_name' => 'Test', 'email' => "runner{$i}@example.com", 'phone' => '01012345678', 'birth_date' => '1995-01-01', 'gender' => 'male', 'kit_type' => 'basic', 'payment_status' => 'paid', 'amount' => 10, 'currency' => 'EGP']));
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.registrations.send-qr-reminders'), ['event_id' => $event->id, 'registration_ids' => [$runners[0]->id]])->assertRedirect();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RunnerQrMail::class, 1);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RunnerQrMail::class, fn ($mail) => $mail->hasTo('runner0@example.com'));
    }

    public function test_admin_can_find_and_configure_an_unpublished_invitation_event(): void
    {
        $event = Event::create(['title' => 'Invitation Trial', 'slug' => 'invitation-trial', 'event_year' => 2026, 'invitation_required' => true, 'registration_enabled' => true]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.events.index'))->assertOk()->assertSee('Invitation Trial')->assertSee(route('admin.events.invitations.index', $event));
        $this->get(route('admin.events.configure', $event))->assertOk()->assertSee('Invitation Trial')->assertSee(route('admin.registrations', ['event_id' => $event->id]));
        $this->get(route('admin.events.switch', ['event' => $event->id]))->assertRedirect(route('admin.events.configure', $event));
    }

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
