<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventAddon;
use App\Models\Race;
use App\Models\RaceKitPhasePrice;
use App\Models\RaceKitPrice;
use App\Models\Registration;
use App\Models\RegistrationPhase;
use App\Services\EventPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EventCatalogAndPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase_pricing_boundaries_and_tiers_resolve_correctly(): void
    {
        $service = app(EventPricingService::class);
        $now = Carbon::parse('2027-01-15 12:00:00');

        $event = Event::create([
            'title' => 'Spring Marathon',
            'slug' => 'spring-marathon',
            'event_year' => 2027,
            'is_published' => true,
            'is_current' => true,
            'registration_enabled' => true,
            'pricing_tiers_enabled' => true,
            'starts_at' => $now->copy()->addMonths(2),
        ]);

        $race = Race::create([
            'event_id' => $event->id,
            'name' => 'Half Marathon',
            'slug' => 'half-21k',
            'distance_label' => '21 KM',
            'is_active' => true,
            'capacity' => 2,
            'min_age' => 16,
            'max_age' => 70,
        ]);

        $kit = RaceKitPrice::create([
            'race_id' => $race->id,
            'kit_type' => 'full',
            'label' => 'Full Kit',
            'requires_shirt' => true,
            'price' => 600,
            'international_price' => 1500,
            'currency' => 'EGP',
            'is_active' => true,
        ]);

        $early = RegistrationPhase::create([
            'event_id' => $event->id,
            'name' => 'Early Bird',
            'slug' => 'early-bird',
            'starts_at' => $now->copy()->subDays(5),
            'ends_at' => $now->copy()->addDays(5),
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $regular = RegistrationPhase::create([
            'event_id' => $event->id,
            'name' => 'Regular',
            'slug' => 'regular',
            'starts_at' => $now->copy()->addDays(6),
            'ends_at' => $now->copy()->addDays(20),
            'sort_order' => 2,
            'is_active' => true,
        ]);

        RaceKitPhasePrice::create([
            'race_kit_price_id' => $kit->id,
            'registration_phase_id' => $early->id,
            'price' => 450,
            'international_price' => 1100,
            'currency' => 'EGP',
            'is_active' => true,
        ]);

        RaceKitPhasePrice::create([
            'race_kit_price_id' => $kit->id,
            'registration_phase_id' => $regular->id,
            'price' => 550,
            'international_price' => 1350,
            'currency' => 'EGP',
            'is_active' => true,
        ]);

        // Inside Early Bird
        $resEarly = $service->resolvePrice($event, $kit, 'resident', $now);
        $this->assertSame(450.0, $resEarly['amount']);
        $this->assertSame('early-bird', $resEarly['phase']->slug);

        $intlEarly = $service->resolvePrice($event, $kit, 'international', $now);
        $this->assertSame(1100.0, $intlEarly['amount']);

        // Inside Regular
        $resRegular = $service->resolvePrice($event, $kit, 'resident', $now->copy()->addDays(10));
        $this->assertSame(550.0, $resRegular['amount']);
        $this->assertSame('regular', $resRegular['phase']->slug);

        // Age eligibility
        $this->assertFalse($service->isAgeEligible($event->starts_at->copy()->subYears(14), $event, $race, $kit));
        $this->assertTrue($service->isAgeEligible($event->starts_at->copy()->subYears(25), $event, $race, $kit));
        $this->assertFalse($service->isAgeEligible($event->starts_at->copy()->subYears(75), $event, $race, $kit));

        // Capacity -> Sold Out
        $this->assertSame(2, $service->remainingCapacity($race, $kit));
        Registration::create([
            'registration_code' => 'KFS-CAP-1',
            'race_id' => $race->id,
            'kit_type' => 'full',
            'first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.com', 'phone' => '01000000001',
            'birth_date' => '1995-01-01', 'gender' => 'male', 'payment_status' => 'paid', 'amount' => 450, 'currency' => 'EGP',
        ]);
        Registration::create([
            'registration_code' => 'KFS-CAP-2',
            'race_id' => $race->id,
            'kit_type' => 'full',
            'first_name' => 'C', 'last_name' => 'D', 'email' => 'c@example.com', 'phone' => '01000000002',
            'birth_date' => '1995-01-01', 'gender' => 'male', 'payment_status' => 'pending', 'amount' => 450, 'currency' => 'EGP',
        ]);
        $this->assertSame(0, $service->remainingCapacity($race, $kit));
        $this->assertSame('sold_out', $service->eventStatus($event, $now));
    }

    public function test_events_directory_and_detail_page_render_new_catalog_fields(): void
    {
        $event = Event::create([
            'title' => 'Delta Coastal Run',
            'title_ar' => 'سباق ساحل الدلتا',
            'slug' => 'delta-coastal-run',
            'event_year' => 2027,
            'location' => 'Baltim Beach',
            'is_published' => true,
            'is_current' => true,
            'registration_enabled' => true,
            'pricing_tiers_enabled' => true,
            'starts_at' => now()->addMonths(1),
            'schedule' => '07:00 AM Start',
            'kit_pickup' => 'Friday 12:00 PM at Stadium',
            'rules' => 'Wear your bib on the front.',
            'faq' => [['question' => 'Can I switch distance?', 'answer' => 'Yes, up to 7 days before the race.']],
        ]);

        $race = Race::create([
            'event_id' => $event->id,
            'name' => '10K Challenge',
            'slug' => '10k-challenge',
            'distance_label' => '10 KM',
            'is_active' => true,
            'capacity' => 100,
        ]);

        RaceKitPrice::create([
            'race_id' => $race->id,
            'kit_type' => 'full',
            'label' => 'Full Kit',
            'requires_shirt' => true,
            'price' => 500,
            'international_price' => 1200,
            'currency' => 'EGP',
            'is_active' => true,
        ]);

        EventAddon::create([
            'event_id' => $event->id,
            'name' => 'Medal Engraving',
            'price' => 100,
            'currency' => 'EGP',
            'is_active' => true,
        ]);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Delta Coastal Run')
            ->assertSee('Open for Registration')
            ->assertSee('10 KM')
            ->assertSee('EGP 500');

        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('07:00 AM Start')
            ->assertSee('Friday 12:00 PM at Stadium')
            ->assertSee('Wear your bib on the front.')
            ->assertSee('Can I switch distance?')
            ->assertSee('Medal Engraving')
            ->assertSee('100 left');
    }

    public function test_unpublished_event_returns_404(): void
    {
        $event = Event::create([
            'title' => 'Secret Event',
            'slug' => 'secret-event',
            'event_year' => 2027,
            'is_published' => false,
        ]);

        $this->get(route('events.show', $event->slug))->assertNotFound();
    }
}
