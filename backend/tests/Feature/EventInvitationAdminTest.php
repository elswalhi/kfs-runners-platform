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

    public function test_custom_kits_are_created_before_distances_and_copied_independently(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $payload = ['wizard' => 1, 'title' => 'Custom event', 'slug' => 'custom-event', 'event_year' => 2027, 'registration_mode' => 'paid', 'qr_fields' => ['race_number'], 'kits' => [
            ['label' => 'Team pack', 'price' => 350, 'requires_shirt' => 1],
            ['label' => 'Supporter', 'price' => 100],
        ]];
        $this->post(route('admin.events.store'), $payload)->assertSessionHasNoErrors();
        $event = Event::where('slug', 'custom-event')->firstOrFail();
        $this->assertCount(0, $event->races);
        $this->assertSame(['team-pack', 'supporter'], $event->kitTemplates()->orderBy('id')->pluck('kit_type')->all());
        [$team, $supporter] = $event->kitTemplates()->orderBy('id')->get();
        $raceData = [
            'name' => 'Five', 'slug' => 'five', 'distance_label' => '5 KM', 'category_type' => 'individual', 'bib_number_start' => 500,
            'kit_ids' => [$team->id], 'kit_prices' => [$team->id => '325.50', $supporter->id => '0'],
        ];
        $this->post(route('admin.events.races.store', $event), $raceData)->assertSessionHasNoErrors();
        $race = $event->races()->firstOrFail();
        $this->assertSame(500, $race->next_bib_number);
        $kit = $race->kitPrices()->where('kit_type', 'team-pack')->firstOrFail();
        $this->assertSame('Team pack', $kit->label);
        $this->assertTrue($kit->needsShirt());
        $this->assertSame('325.50', $kit->price);
        $this->assertCount(1, $race->kitPrices);
        $this->assertSame('350.00', $team->fresh()->price);
        $this->put(route('admin.events.races.kits.update', [$event, $race, $kit]), ['label' => 'Team pack', 'price' => 400, 'requires_shirt' => 1, 'is_active' => 1])->assertSessionHasNoErrors();
        $raceData['name'] = 'Ten'; $raceData['slug'] = 'ten'; $raceData['distance_label'] = '10 KM';
        $raceData['kit_ids'] = [$supporter->id, $team->id];
        $raceData['kit_prices'] = [$team->id => '350', $supporter->id => '85.25'];
        $this->post(route('admin.events.races.store', $event), $raceData)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('race_kit_prices', ['race_id' => $event->races()->where('slug', 'ten')->value('id'), 'kit_type' => 'supporter', 'price' => 85.25]);
        $this->assertSame('350.00', $event->races()->where('slug', 'ten')->firstOrFail()->kitPrices()->where('kit_type', 'team-pack')->firstOrFail()->price);
        $this->assertSame('400.00', $kit->fresh()->price);
        $this->get(route('admin.events.configure', $event))->assertOk()->assertSee('Default kits for new distances')->assertDontSee('Full kit price (optional)');
    }

    public function test_distance_selection_checks_event_ownership_and_prices_before_saving(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $event = Event::create(['title' => 'Race', 'slug' => 'test-price', 'event_year' => 2027]);
        $other = Event::create(['title' => 'Other', 'slug' => 'other-price', 'event_year' => 2027]);
        $data = ['name' => 'Five', 'slug' => 'five', 'distance_label' => '5 KM', 'category_type' => 'individual', 'bib_number_start' => 500];
        $url = route('admin.events.races.store', $event);
        $kit = ['kit_type' => 'vip', 'label' => 'VIP', 'price' => 100];
        $id = $event->kitTemplates()->create($kit)->id;
        $foreign = $other->kitTemplates()->create($kit)->id;
        $this->post($url, $data)->assertSessionHasErrors('kit_ids');
        $this->post($url, $data + ['kit_ids' => [$foreign], 'kit_prices' => [$foreign => 90]])->assertSessionHasErrors('kit_ids.0');
        $this->post($url, $data + ['kit_ids' => [$id, $id], 'kit_prices' => [$id => 90]])->assertSessionHasErrors('kit_ids.0');
        foreach ([null, 1, '1.001', -1, '2.555'] as $invalid) {
            $this->post($url, $data + ['kit_ids' => [$id], 'kit_prices' => [$id => $invalid]])->assertSessionHasErrors("kit_prices.$id");
        }
        $this->assertFalse($event->races()->exists());
        $event->update(['free_registration' => true]);
        $this->post($url, $data + ['kit_ids' => [$id], 'kit_prices' => [$id => 0]])->assertSessionHasNoErrors();
        $this->assertSame('0.00', $event->races()->firstOrFail()->kitPrices()->firstOrFail()->price);
        $this->post($url, [...$data, 'slug' => 'draft', 'is_active' => 0])->assertSessionHasNoErrors();
        $this->assertCount(0, $event->races()->where('slug', 'draft')->firstOrFail()->kitPrices);
    }

    public function test_kit_defaults_validate_prices_and_are_scoped_without_changing_existing_races(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $payload = ['wizard' => 1, 'title' => 'Invalid', 'slug' => 'invalid-custom', 'event_year' => 2027, 'registration_mode' => 'paid', 'qr_fields' => ['race_number'], 'kits' => [['label' => 'Free kit', 'price' => 0]]];
        $this->post(route('admin.events.store'), $payload)->assertSessionHasErrors('kits.0.price');
        $this->assertDatabaseMissing('events', ['slug' => 'invalid-custom']);
        $payload['registration_mode'] = 'free';
        $this->post(route('admin.events.store'), $payload)->assertSessionHasNoErrors();
        $event = Event::where('slug', 'invalid-custom')->firstOrFail();
        $template = $event->kitTemplates()->firstOrFail();
        $other = Event::create(['title' => 'Other', 'slug' => 'other-scope', 'event_year' => 2027]);
        $this->put(route('admin.events.kit-templates.update', [$other, $template]), ['label' => 'Invalid', 'price' => 50])->assertNotFound();
        $manager = User::factory()->create(['role' => 'event_manager']);
        $manager->raceDayEvents()->attach($other);
        $this->actingAs($manager)->delete(route('admin.events.kit-templates.destroy', [$event, $template]))->assertForbidden();
        $this->assertDatabaseHas('event_kit_templates', ['id' => $template->id, 'label' => 'Free kit']);
    }

    public function test_wizard_can_create_event_with_only_one_kit(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.events.store'), ['wizard' => 1, 'title' => 'Single kit', 'slug' => 'single-kit', 'event_year' => 2027, 'registration_mode' => 'free', 'race_name' => 'Five', 'race_slug' => 'five', 'distance_label' => '5 KM', 'category_type' => 'individual', 'bib_number_start' => 500, 'basic_price' => 0, 'qr_fields' => ['race_number']])->assertSessionHasNoErrors();
        $race = Event::where('slug', 'single-kit')->firstOrFail()->races()->firstOrFail();
        $this->assertSame(['basic'], $race->kitPrices()->pluck('kit_type')->all());
    }

    public function test_event_kit_management_preserves_existing_registration_name_and_scope(): void
    {
        $event = Event::create(['title' => 'Kits', 'slug' => 'kits-event', 'event_year' => 2027, 'free_registration' => true]);
        $other = Event::create(['title' => 'Other kits', 'slug' => 'other-kits', 'event_year' => 2027]);
        $race = $event->races()->create(['name' => 'Run', 'slug' => 'run', 'distance_label' => '5 KM', 'category_type' => 'individual', 'is_active' => true]);
        $kit = $race->kitPrices()->create(['kit_type' => 'basic', 'label' => 'Basic Kit', 'price' => 0, 'currency' => 'EGP', 'is_active' => true]);
        $runner = \App\Models\Registration::create(['race_id' => $race->id, 'registration_code' => 'KFS-KIT-OLD', 'first_name' => 'Old', 'last_name' => 'Runner', 'email' => 'old@example.com', 'phone' => '01012345678', 'birth_date' => '1995-01-01', 'gender' => 'male', 'kit_type' => 'basic', 'payment_status' => 'paid', 'amount' => 0, 'currency' => 'EGP']);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->put(route('admin.events.races.kits.update', [$event, $race, $kit]), ['label' => 'New name', 'price' => 0, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame('Basic Kit', $runner->fresh()->kitLabel());
        $this->post(route('admin.events.races.kits.store', [$other, $race]), ['kit_type' => 'elite', 'label' => 'Elite', 'price' => 0])->assertNotFound();
        $this->put(route('admin.events.races.kits.update', [$event, $race, $kit]), ['label' => 'New name', 'price' => 0])->assertSessionHasErrors();
        $this->post(route('admin.events.races.kits.store', [$event, $race]), ['kit_type' => 'elite', 'label' => 'Elite', 'price' => 0])->assertSessionHasNoErrors();
        $this->put(route('admin.events.races.kits.update', [$event, $race, $kit]), ['label' => 'New name', 'price' => 0])->assertSessionHasNoErrors();
    }

    public function test_event_registration_and_email_settings_are_isolated(): void
    {
        $first = Event::create(['title' => 'One', 'slug' => 'one', 'event_year' => 2027]);
        $other = Event::create(['title' => 'Two', 'slug' => 'two', 'event_year' => 2027]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->put(route('admin.events.settings.update', $first), ['free_registration' => 1, 'registration_fields_present' => 1, 'registration_fields' => ['gender'], 'confirmation_subject' => 'Event one', 'confirmation_message' => 'Meet at 8'])->assertSessionHasNoErrors();
        $this->assertTrue($first->fresh()->free_registration);
        $this->assertSame(['gender'], $first->fresh()->requiredRegistrationFields());
        $this->assertSame('Meet at 8', $first->fresh()->confirmation_message);
        $this->assertFalse($other->fresh()->free_registration);
        $this->assertSame(['birthDate', 'gender', 'idNumber'], $other->fresh()->requiredRegistrationFields());
        $this->put(route('admin.events.settings.update', $first), ['registration_fields_present' => 1])->assertSessionHasNoErrors();
        $this->assertSame([], $first->fresh()->requiredRegistrationFields());
    }

    public function test_admin_can_create_new_staff_roles_and_event_manager_requires_assignment(): void
    {
        $event = Event::create(['title' => 'Assigned', 'slug' => 'assigned-role', 'event_year' => 2027]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['finance', 'store_manager'] as $role) {
            $this->post(route('admin.staff.store'), ['name' => 'Staff', 'email' => "$role@example.com", 'password' => 'TestingPass123!', 'role' => $role])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('users', ['email' => "$role@example.com", 'role' => $role]);
        }
        $this->post(route('admin.staff.store'), ['name' => 'Manager', 'email' => 'manager@example.com', 'password' => 'TestingPass123!', 'role' => 'event_manager'])->assertSessionHasErrors('events');
        $this->post(route('admin.staff.store'), ['name' => 'Manager', 'email' => 'manager@example.com', 'password' => 'TestingPass123!', 'role' => 'event_manager', 'events' => [$event->id]])->assertSessionHasNoErrors();
        $this->assertTrue(User::where('email', 'manager@example.com')->firstOrFail()->raceDayEvents()->whereKey($event->id)->exists());
    }

    public function test_new_staff_roles_can_sign_in_to_their_own_home_pages(): void
    {
        foreach (['event_manager' => 'admin.events.index', 'finance' => 'admin.payments', 'store_manager' => 'admin.shop.index'] as $role => $destination) {
            $user = User::factory()->create(['role' => $role, 'password' => 'TestingPass123!']);
            $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'TestingPass123!'])->assertRedirect(route($destination));
            $this->assertAuthenticatedAs($user);
            $this->post(route('admin.logout'))->assertRedirect();
        }
    }

    public function test_event_creation_wizard_saves_distance_prices_and_qr_together(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = ['wizard' => 1, 'title' => 'Wizard race', 'slug' => 'wizard-race', 'event_year' => 2027, 'is_current' => 1, 'registration_enabled' => 1, 'registration_mode' => 'invitation', 'race_name' => 'Five', 'race_slug' => 'five', 'distance_label' => '5 KM', 'category_type' => 'individual', 'bib_number_start' => 500, 'full_price' => 0, 'basic_price' => 0, 'qr_fields' => ['race_number', 'runner_name']];
        $this->post(route('admin.events.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $event = Event::where('slug', 'wizard-race')->firstOrFail();
        $this->assertSame(['race_number', 'runner_name'], $event->qr_fields);
        $race = $event->races()->firstOrFail();
        $this->assertSame(500, $race->next_bib_number);
        $this->assertSame(2, $race->kitPrices()->where('price', 0)->count());
        $data['slug'] = 'invalid-paid'; $data['registration_mode'] = 'paid';
        $this->post(route('admin.events.store'), $data)->assertSessionHasErrors(['full_price', 'basic_price']);
        $this->assertDatabaseMissing('events', ['slug' => 'invalid-paid']);
    }

    public function test_event_manager_is_scoped_to_assigned_event_and_cannot_change_the_default(): void
    {
        $first = Event::create(['title' => 'Managed Event', 'slug' => 'managed-event', 'event_year' => 2026]);
        $second = Event::create(['title' => 'Private Event', 'slug' => 'private-event', 'event_year' => 2026]);
        $manager = User::factory()->create(['role' => 'event_manager']);
        $manager->raceDayEvents()->attach($first);
        $this->actingAs($manager)->get(route('admin.events.index'))->assertOk()->assertSee('Managed Event')->assertDontSee('Private Event');
        $this->get(route('admin.events.configure', $first))->assertOk()->assertDontSee('Private Event');
        $this->get(route('admin.events.configure', $second))->assertForbidden();
        $this->get(route('admin.registrations'))->assertForbidden();
        $this->get(route('admin.registrations', ['event_id' => $first->id]))->assertOk();
        $this->get(route('admin.registrations', ['event_id' => $second->id]))->assertForbidden();
        $race = $second->races()->create(['name' => 'Private', 'slug' => 'private', 'distance_label' => '5 KM', 'category_type' => 'individual', 'is_active' => true]);
        $runner = \App\Models\Registration::create(['race_id' => $race->id, 'registration_code' => 'KFS-PRIVATE', 'bib_number' => 123, 'first_name' => 'Private', 'last_name' => 'Runner', 'email' => 'private@example.com', 'phone' => '01012345678', 'birth_date' => '1995-01-01', 'gender' => 'male', 'kit_type' => 'basic', 'payment_status' => 'paid', 'amount' => 10, 'currency' => 'EGP']);
        $this->get(route('admin.registrations.show', $runner))->assertForbidden();
        $this->post(route('admin.registrations.kit-pickup', $runner))->assertForbidden();
        $this->post(route('admin.events.races.store', $second), [])->assertForbidden();
        $this->put(route('admin.events.settings.update', $first), ['is_default' => 1])->assertForbidden();
        $this->get(route('admin.shop.index'))->assertForbidden();
        $this->get(route('admin.staff.index'))->assertForbidden();
    }

    public function test_finance_and_store_managers_are_restricted_to_their_areas(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);
        $this->actingAs($finance)->get(route('admin.payments'))->assertOk();
        $this->get(route('admin.shop.orders'))->assertOk();
        $this->get(route('admin.shop.index'))->assertForbidden();
        $this->get(route('admin.staff.index'))->assertForbidden();
        $store = User::factory()->create(['role' => 'store_manager']);
        $this->actingAs($store)->get(route('admin.shop.index'))->assertOk();
        $this->get(route('admin.payments'))->assertForbidden();
        $this->get(route('admin.staff.index'))->assertForbidden();
    }

    public function test_volunteer_can_sign_in_but_regular_user_cannot_use_staff_login(): void
    {
        $staff = User::factory()->create(['role' => 'volunteer', 'password' => 'TestingPass123!']);
        $this->post(route('admin.login.store'), ['email' => $staff->email, 'password' => 'TestingPass123!'])->assertRedirect(route('admin.race-day'));
        $this->assertAuthenticatedAs($staff);
        $this->post(route('admin.logout'))->assertRedirect();
        $user = User::factory()->create(['role' => 'user', 'password' => 'TestingPass123!']);
        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'TestingPass123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_volunteer_is_limited_to_assigned_events_and_cannot_access_admin(): void
    {
        $first = Event::create(['title' => 'Assigned Event', 'slug' => 'assigned-event', 'event_year' => 2026]);
        $second = Event::create(['title' => 'Other Event', 'slug' => 'other-event', 'event_year' => 2026]);
        $staff = User::factory()->create(['role' => 'volunteer']);
        $staff->raceDayEvents()->attach($first);
        $race = $second->races()->create(['name' => 'Test', 'slug' => 'test', 'distance_label' => '5 KM', 'category_type' => 'individual', 'is_active' => true]);
        $runner = \App\Models\Registration::create(['race_id' => $race->id, 'registration_code' => 'KFS-STAFF', 'bib_number' => 123, 'first_name' => 'Runner', 'last_name' => 'Test', 'email' => 'runner@example.com', 'phone' => '01012345678', 'birth_date' => '1995-01-01', 'gender' => 'male', 'kit_type' => 'basic', 'payment_status' => 'paid', 'amount' => 10, 'currency' => 'EGP']);
        $this->actingAs($staff)->get(route('admin.race-day'))->assertOk()->assertSee('Assigned Event')->assertDontSee('Other Event');
        $this->post(route('admin.race-day.search'), ['event_id' => $second->id, 'code' => '123'])->assertForbidden();
        $this->post(route('admin.registrations.kit-pickup', $runner))->assertForbidden();
        $this->get(route('admin.registrations'))->assertForbidden();
        $this->get(route('admin.staff.index'))->assertForbidden();
        $this->assertNull($runner->fresh()->kit_collected_at);
        $staff->raceDayEvents()->attach($second);
        $this->post(route('admin.registrations.kit-pickup', $runner))->assertSessionHasNoErrors();
        $this->assertNotNull($runner->fresh()->kit_collected_at);
    }

    public function test_admin_can_create_volunteer_and_revoke_event_access(): void
    {
        $event = Event::create(['title' => 'Staff Event', 'slug' => 'staff-event', 'event_year' => 2026]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.staff.store'), ['name' => 'Volunteer', 'email' => 'volunteer@example.com', 'password' => 'VeryStrongPass123!', 'events' => [$event->id]])->assertSessionHasNoErrors();
        $volunteer = User::where('email', 'volunteer@example.com')->firstOrFail();
        $this->assertSame('volunteer', $volunteer->role);
        $this->assertTrue($volunteer->raceDayEvents()->whereKey($event->id)->exists());
        $this->put(route('admin.staff.update', $volunteer), [])->assertSessionHasNoErrors();
        $this->assertFalse($volunteer->raceDayEvents()->exists());
    }

    public function test_dashboard_shows_real_business_totals_and_pending_receipts(): void
    {
        \App\Models\BusBooking::create(['reference' => 'BUS-PAID', 'name' => 'Paid rider', 'phone' => '01000000000', 'amount' => 350, 'payment_status' => 'paid']);
        \App\Models\BusBooking::create(['reference' => 'BUS-WAIT', 'name' => 'Waiting rider', 'phone' => '01000000000', 'amount' => 350, 'payment_status' => 'pending', 'receipt_path' => 'receipt.jpg']);
        \App\Models\ShopOrder::create(['reference' => 'SHOP-PAID', 'name' => 'Buyer', 'phone' => '', 'email' => '', 'total' => 200, 'payment_method' => 'wallet', 'payment_status' => 'paid']);
        \App\Models\ShopOrder::create(['reference' => 'SHOP-WAIT', 'name' => 'Buyer', 'phone' => '', 'email' => '', 'total' => 200, 'payment_method' => 'wallet', 'payment_status' => 'pending']);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.dashboard'))->assertOk()->assertSee('350.00')->assertSee('200.00')->assertSee('store transfers')->assertSee('bus receipts');
    }

    public function test_race_day_search_is_event_scoped_and_supports_qr_reference(): void
    {
        $first = Event::create(['title' => 'First Event', 'slug' => 'first-event', 'event_year' => 2026]);
        $second = Event::create(['title' => 'Second Event', 'slug' => 'second-event', 'event_year' => 2026]);
        foreach ([$first, $second] as $i => $event) {
            $race = $event->races()->create(['name' => 'Test', 'slug' => 'test', 'distance_label' => '5 KM', 'category_type' => 'individual', 'is_active' => true]);
            \App\Models\Registration::create(['race_id' => $race->id, 'registration_code' => 'KFS-SEARCH-'.$i, 'bib_number' => 123, 'first_name' => $i ? 'SecondRunner' : 'FirstRunner', 'last_name' => 'Test', 'email' => "runner{$i}@example.com", 'phone' => '01012345678', 'birth_date' => '1995-01-01', 'gender' => 'male', 'kit_type' => 'basic', 'payment_status' => 'paid', 'amount' => 10, 'currency' => 'EGP']);
        }
        $this->post(route('admin.race-day.search'), ['event_id' => $first->id, 'code' => '123'])->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.race-day.search'), ['event_id' => $first->id, 'code' => "RACE NUMBER: 123\nREGISTRATION REF: KFS-SEARCH-0"])->assertOk()->assertSee('FirstRunner')->assertDontSee('SecondRunner');
        $this->post(route('admin.race-day.search'), ['event_id' => $second->id, 'code' => '123'])->assertOk()->assertSee('SecondRunner')->assertDontSee('FirstRunner');
    }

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
