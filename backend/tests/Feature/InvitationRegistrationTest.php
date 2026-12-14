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

    public function test_wizard_kit_and_later_distance_work_through_payment_qr_and_email(): void
    {
        $this->actingAs(\App\Models\User::factory()->create(['role' => 'admin']));
        $this->post(route('admin.events.store'), [
            'wizard' => 1, 'title' => 'New event', 'slug' => 'new-event', 'event_year' => 2027,
            'registration_mode' => 'paid', 'is_current' => 1, 'registration_enabled' => 1, 'payments_enabled' => 1,
            'qr_fields' => ['race_number', 'kit_type', 'tshirt_size'],
            'kits' => [['label' => 'Team Pack', 'price' => 350, 'requires_shirt' => 1], ['label' => 'Spectator', 'price' => 50]],
        ])->assertSessionHasNoErrors();
        $event = Event::where('slug', 'new-event')->firstOrFail();
        $teamKit = $event->kitTemplates()->where('kit_type', 'team-pack')->firstOrFail();
        $this->post(route('admin.events.races.store', $event), [
            'kit_ids' => [$teamKit->id], 'kit_prices' => [$teamKit->id => 275.25],
            'name' => 'Five', 'slug' => 'invite-run', 'distance_label' => '5 KM', 'category_type' => 'individual', 'bib_number_start' => 500,
        ])->assertSessionHasNoErrors();
        config(['easykash.api_key' => 'test-key', 'easykash.hmac_secret' => 'test-secret']);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['redirectUrl' => 'https://easykash.net/pay/test'], 200)]);
        \Illuminate\Support\Facades\Mail::fake();
        $payload = $this->payload($event->slug); $payload['kit'] = 'team-pack'; $payload['shirtSize'] = 'L';
        $this->postJson('/api/registrations', [...$payload, 'kit' => 'spectator'])->assertUnprocessable();
        $this->postJson('/api/registrations', $payload)->assertCreated()->assertJsonPath('data.amount', 275.25)->assertJsonPath('data.payment_status', 'pending');
        $registration = Registration::where('email', 'runner@example.test')->firstOrFail();
        $this->assertNull($registration->bib_number);
        \Illuminate\Support\Facades\Mail::assertNothingSent();
        $callback = ['ProductCode' => 'race', 'Amount' => '275.25', 'ProductType' => 'race', 'PaymentMethod' => 'card', 'status' => 'PAID', 'easykashRef' => 'gateway-ref', 'customerReference' => $registration->registration_code];
        $callback['signatureHash'] = hash_hmac('sha512', implode('', $callback), 'test-secret');
        $this->postJson('/api/payments/easykash/callback', $callback)->assertOk();
        $registration->refresh();
        $this->assertSame('paid', $registration->payment_status);
        $this->assertSame(500, $registration->bib_number);
        $qr = \App\Services\QrCodeService::buildRunnerPayload($registration);
        $this->assertStringContainsString('KIT: Team Pack', $qr);
        $this->assertStringContainsString('T-SHIRT SIZE: L', $qr);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RegistrationDetailsMail::class, fn ($mail) => $mail->details['kit_label'] === 'Team Pack' && count($mail->details['qr_codes']) === 1);
    }

    public function test_custom_paid_kit_callback_assigns_bib_and_sends_correct_qr(): void
    {
        [$event, $race] = $this->eventAndRace();
        $event->update(['invitation_required' => false, 'free_registration' => false, 'payments_enabled' => true]);
        $race->kitPrices()->delete();
        $race->kitPrices()->create(['kit_type' => 'elite', 'label' => 'Elite Package', 'requires_shirt' => false, 'price' => 275, 'currency' => 'EGP', 'is_active' => true]);
        config(['easykash.api_key' => 'test-key', 'easykash.hmac_secret' => 'test-secret']);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['redirectUrl' => 'https://easykash.net/pay/test'], 200)]);
        \Illuminate\Support\Facades\Mail::fake();
        $payload = $this->payload($event->slug); $payload['kit'] = 'elite';
        $this->postJson('/api/registrations', $payload)->assertCreated()->assertJsonPath('data.amount', 275)->assertJsonPath('data.payment_status', 'pending');
        $registration = Registration::where('email', 'runner@example.test')->firstOrFail();
        $this->assertNull($registration->bib_number);
        $callback = ['ProductCode' => 'race', 'Amount' => '275.00', 'ProductType' => 'race', 'PaymentMethod' => 'card', 'status' => 'PAID', 'easykashRef' => 'gateway-ref', 'customerReference' => $registration->registration_code];
        $callback['signatureHash'] = hash_hmac('sha512', implode('', $callback), 'test-secret');
        $this->postJson('/api/payments/easykash/callback', $callback)->assertOk();
        $registration->refresh();
        $this->assertSame('paid', $registration->payment_status);
        $this->assertNotNull($registration->bib_number);
        $this->assertStringContainsString('KIT: Elite Package', \App\Services\QrCodeService::buildRunnerPayload($registration));
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RegistrationDetailsMail::class, fn ($mail) => $mail->details['kit_label'] === 'Elite Package');
    }

    public function test_custom_kit_registration_preserves_shirt_qr_and_confirmation(): void
    {
        [$event, $race] = $this->eventAndRace();
        $event->update(['invitation_required' => false, 'free_registration' => true]);
        $race->kitPrices()->delete();
        $race->kitPrices()->create(['kit_type' => 'premium', 'label' => 'Premium Pack', 'requires_shirt' => true, 'price' => 350, 'currency' => 'EGP', 'is_active' => true]);
        $payload = $this->payload($event->slug); $payload['kit'] = 'premium';
        $this->postJson('/api/registrations', $payload)->assertUnprocessable();
        $payload['shirtSize'] = 'L';
        \Illuminate\Support\Facades\Mail::fake();
        $this->postJson('/api/registrations', $payload)->assertCreated()->assertJsonPath('data.amount', 0);
        $registration = Registration::where('email', 'runner@example.test')->firstOrFail();
        $this->assertSame('L', $registration->shirt_size);
        $this->assertStringContainsString('KIT: Premium Pack', \App\Services\QrCodeService::buildRunnerPayload($registration));
        $this->assertStringContainsString('T-SHIRT SIZE: L', \App\Services\QrCodeService::buildRunnerPayload($registration));
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RegistrationDetailsMail::class, fn ($mail) => $mail->details['kit_label'] === 'Premium Pack');
    }

    public function test_custom_kit_for_group_rejects_unavailable_choice_and_preserves_sizes(): void
    {
        [$event, $race] = $this->eventAndRace();
        $event->update(['invitation_required' => false, 'free_registration' => true]);
        $race->kitPrices()->delete();
        $race->kitPrices()->create(['kit_type' => 'premium', 'label' => 'Premium Pack', 'requires_shirt' => true, 'price' => 350, 'currency' => 'EGP', 'is_active' => true]);
        $runner = ['firstName' => 'Test', 'lastName' => 'Runner', 'birthDate' => '1990-01-01', 'gender' => 'male', 'idNumber' => '123456789', 'race' => 'invite-run', 'kit' => 'premium', 'shirtSize' => 'XL'];
        $payload = ['event' => $event->slug, 'buyerFirstName' => 'Buyer', 'buyerLastName' => 'Runner', 'buyerEmail' => 'buyer@example.test', 'buyerPhone' => '01012345678', 'runners' => [$runner, $runner], 'terms' => 1];
        $invalid = $payload; $invalid['runners'][1]['kit'] = 'basic';
        $this->postJson('/api/registrations', $invalid)->assertUnprocessable();
        \Illuminate\Support\Facades\Mail::fake();
        $this->postJson('/api/registrations', $payload)->assertCreated();
        $this->assertSame(2, Registration::where('kit_type', 'premium')->where('shirt_size', 'XL')->count());
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RegistrationDetailsMail::class, fn ($mail) => count($mail->details['qr_codes']) === 2 && $mail->details['runners'][0]['kit_label'] === 'Premium Pack');
    }

    public function test_open_free_event_respects_event_fields_and_does_not_require_invitation(): void
    {
        [$event] = $this->eventAndRace();
        $event->update(['invitation_required' => false, 'free_registration' => true, 'registration_fields' => ['gender']]);
        $payload = $this->payload($event->slug);
        unset($payload['birthDate'], $payload['idNumber'], $payload['gender']);
        $this->postJson('/api/registrations', $payload)->assertUnprocessable()->assertJsonValidationErrors('gender');
        $payload['gender'] = 'male';
        $this->mock(RegistrationEmailService::class)->shouldReceive('sendRegistration')->once()->andReturnTrue();
        $this->postJson('/api/registrations', $payload)->assertCreated()->assertJsonPath('data.amount', 0)->assertJsonPath('data.payment_status', 'paid');
        $this->assertDatabaseHas('registrations', ['email' => 'runner@example.test', 'birth_date' => null, 'id_number' => null, 'gender' => 'male']);
    }

    public function test_free_event_confirmation_email_uses_event_message_and_keeps_qr(): void
    {
        [$event] = $this->eventAndRace();
        $event->update(['invitation_required' => false, 'free_registration' => true, 'confirmation_subject' => 'Welcome to our race', 'confirmation_message' => 'See you at the start']);
        \Illuminate\Support\Facades\Mail::fake();
        $this->postJson('/api/registrations', $this->payload($event->slug))->assertCreated();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RegistrationDetailsMail::class, function ($mail) {
            return $mail->details['confirmation_subject'] === 'Welcome to our race' && $mail->details['confirmation_message'] === 'See you at the start' && count($mail->details['qr_codes']) === 1;
        });
    }

    public function test_open_free_group_respects_optional_fields_for_every_runner(): void
    {
        [$event] = $this->eventAndRace();
        $event->update(['invitation_required' => false, 'free_registration' => true, 'registration_fields' => []]);
        $runner = ['firstName' => 'Test', 'lastName' => 'Runner', 'race' => 'invite-run', 'kit' => 'basic'];
        $this->mock(RegistrationEmailService::class)->shouldReceive('sendTeam')->once()->andReturnTrue();
        $this->postJson('/api/registrations', ['event' => $event->slug, 'buyerFirstName' => 'Buyer', 'buyerLastName' => 'Runner', 'buyerEmail' => 'buyer@example.test', 'buyerPhone' => '01012345678', 'runners' => [$runner, $runner], 'terms' => 1])->assertCreated()->assertJsonPath('data.amount', 0);
        $this->assertSame(2, Registration::whereNull('birth_date')->whereNull('gender')->whereNull('id_number')->count());
    }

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
