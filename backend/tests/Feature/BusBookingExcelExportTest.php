<?php

namespace Tests\Feature;

use App\Models\BusBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusBookingExcelExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_includes_all_pages_with_ticks_only_for_paid_bookings(): void
    {
        foreach (range(1, 27) as $index) {
            BusBooking::create([
                'reference' => 'excel-'.$index, 'name' => 'Runner '.$index,
                'phone' => '01012345678', 'amount' => 350,
                'payment_status' => $index === 1 ? 'paid' : 'pending',
            ]);
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $response = $this->getJson(route('admin.bus.export', ['format' => 'excel', 'page' => 2]));
        $response->assertOk()->assertJsonCount(27, 'rows');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $rows = collect($response->json('rows'));
        $this->assertSame('✓', $rows->firstWhere(2, 'Runner 1')[5]);
        $this->assertNull($rows->firstWhere(2, 'Runner 2')[5]);
        $this->assertSame('01012345678', $rows->first()[3]);
        $this->assertSame(range(1, 27), $rows->pluck(0)->all());
        $this->assertSame(1, BusBooking::where('payment_status', 'paid')->count());
    }

    public function test_excel_export_respects_search_payment_dates_and_deleted_tab(): void
    {
        $base = ['phone' => '', 'amount' => 350, 'payment_status' => 'paid'];
        BusBooking::forceCreate([...$base, 'reference' => 'active', 'name' => 'Ahmed Active', 'created_at' => '2026-12-17 10:00:00']);
        BusBooking::forceCreate([...$base, 'reference' => 'pending', 'name' => 'Ahmed Pending', 'payment_status' => 'pending', 'created_at' => '2026-12-17 10:00:00']);
        BusBooking::forceCreate([...$base, 'reference' => 'old', 'name' => 'Ahmed Old', 'created_at' => '2026-12-16 10:00:00']);
        BusBooking::forceCreate([...$base, 'reference' => 'other', 'name' => 'Other Runner', 'created_at' => '2026-12-17 10:00:00']);
        $deleted = BusBooking::forceCreate([...$base, 'reference' => 'deleted', 'name' => 'Ahmed Deleted', 'created_at' => '2026-12-17 10:00:00']);
        $deleted->delete();

        $this->actingAs(User::factory()->create(['role' => 'finance']));
        $filters = ['format' => 'excel', 'search' => 'Ahmed', 'status' => 'paid', 'from' => '2026-12-17', 'to' => '2026-12-17'];
        $this->getJson(route('admin.bus.export', $filters))
            ->assertOk()->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.2', 'Ahmed Active');
        $this->getJson(route('admin.bus.export', [...$filters, 'tab' => 'deleted']))
            ->assertOk()->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.2', 'Ahmed Deleted');
        $this->getJson(route('admin.bus.export', ['format' => 'excel', 'search' => 'No matches']))
            ->assertOk()->assertExactJson(['rows' => []]);
        $this->getJson(route('admin.bus.export', ['format' => 'excel', 'status' => 'invalid']))->assertUnprocessable();
    }

    public function test_export_requires_an_authorized_account_and_button_is_on_the_page(): void
    {
        $url = route('admin.bus.export', ['format' => 'excel']);
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => 'volunteer']))->getJson($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.bus.index'))
            ->assertOk()->assertSee('id="bus-export-excel"', false)->assertSee('Download printable Excel');
    }
}
