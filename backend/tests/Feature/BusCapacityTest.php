<?php

namespace Tests\Feature;

use App\Models\BusBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusCapacityTest extends TestCase
{
    use RefreshDatabase;

    private function addBookings(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            BusBooking::create(['reference' => 'ref-'.$i, 'name' => 'Guest '.$i, 'phone' => '01012345678', 'amount' => 350, 'payment_status' => $i % 2 ? 'paid' : 'pending']);
        }
    }

    public function test_last_seat_closes_booking_and_rejects_further_submissions(): void
    {
        Storage::fake('local'); Mail::fake();
        $this->addBookings(30);
        $this->get(route('bus.create'))->assertOk()->assertViewHas('remainingSeats', 1)->assertSee('Available seats');
        $data = ['name' => 'Last Guest', 'phone' => '01012345678', 'displayed_price' => 350, 'receipt' => UploadedFile::fake()->image('receipt.jpg')];
        $this->post(route('bus.store'), $data)->assertRedirect();
        $this->assertSame(31, BusBooking::count());
        $this->get(route('bus.create'))->assertViewHas('remainingSeats', 0)->assertSee('Bus booking is full. Registration is closed.')->assertDontSee('I have transferred — submit booking');
        $data['receipt'] = UploadedFile::fake()->image('second.jpg');
        $this->post(route('bus.store'), $data)->assertSessionHasErrors('capacity');
        $this->assertSame(31, BusBooking::count());
        $this->assertCount(1, Storage::disk('local')->files('bus-receipts'));
    }

    public function test_manual_booking_can_exceed_capacity_but_public_booking_and_restore_cannot(): void
    {
        $this->addBookings(31);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.bus.index'))->assertOk()->assertSee('The bus has reached 31 bookings. Adding another booking will exceed capacity.');
        $this->post(route('admin.bus.store'), ['name' => 'Extra guest'])->assertSessionHasErrorsIn('manualBooking', 'capacity');
        $this->post(route('admin.bus.store'), ['name' => 'Extra guest', 'override_capacity' => '1'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(32, BusBooking::count());
        $this->get(route('bus.create'))->assertViewHas('remainingSeats', 0)->assertSee('Bus booking is full. Registration is closed.');
        Storage::fake('local');
        $this->post(route('bus.store'), ['name' => 'Public guest', 'phone' => '01012345678', 'displayed_price' => 350, 'receipt' => UploadedFile::fake()->image('receipt.jpg')])->assertSessionHasErrors('capacity');
        $this->assertSame(32, BusBooking::count());
        $removed = BusBooking::firstOrFail(); $removed->delete();
        $this->patch(route('admin.bus.restore', $removed->id))->assertSessionHasErrors('capacity');
        $this->assertSame(31, BusBooking::count());
        BusBooking::where('name', 'Extra guest')->firstOrFail()->delete();
        $this->patch(route('admin.bus.restore', $removed->id))->assertSessionHasNoErrors();
        $this->assertSame(31, BusBooking::count());
    }
}
