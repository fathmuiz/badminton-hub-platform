<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentScheme;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Services\BookingService;
use App\Services\GorService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomerBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'midtrans.server_key' => 'SB-Mid-server-test',
            'midtrans.client_key' => 'SB-Mid-client-test',
            'midtrans.is_production' => false,
        ]);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-test-token'], 200),
        ]);
    }

    public function test_online_booking_rejects_a_past_date(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $court = Court::query()->create([
            'name' => 'Lapangan Tanggal Lampau',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $pastDate = Carbon::now('Asia/Jakarta')->subDay()->format('Y-m-d');

        try {
            app(BookingService::class)->createOnlineBooking($customer, $court->id, $pastDate, 10, 11);
            $this->fail('Booking online dengan tanggal yang sudah lewat seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('start_hour', $exception->errors());
        }
    }

    public function test_customer_can_book_without_payment_proof_and_prevent_double_booking(): void
    {
        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'phone' => '081234567890',
        ]);
        $otherCustomer = User::factory()->create([
            'role' => UserRole::Customer,
            'phone' => '081234567899',
        ]);
        $court = Court::query()->create([
            'name' => 'Lapangan Merah',
            'price_per_hour' => 55000,
            'description' => 'Vinyl merah',
            'is_active' => true,
        ]);
        $date = Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d');

        $this->actingAs($customer)->get('/booking')
            ->assertOk()
            ->assertSee('55000');

        $response = $this->actingAs($customer)->post('/booking', [
            'court_id' => $court->id,
            'date' => $date,
            'start_hour' => 18,
            'end_hour' => 20,
        ]);

        $booking = Booking::query()->firstOrFail();
        $this->assertSame(110000, $booking->total_price);
        $this->assertSame(BookingStatus::MenungguPembayaran, $booking->status);
        $response->assertRedirect(route('customer.payment', ['bookingPublicId' => $booking->public_id]));

        $this->actingAs($otherCustomer)->post('/booking', [
            'court_id' => $court->id,
            'date' => $date,
            'start_hour' => 19,
            'end_hour' => 21,
        ])->assertSessionHasErrors('start_hour');

        $this->actingAs($otherCustomer)->post("/payment/{$booking->public_id}", [
            'payment_scheme' => 'lunas',
            'payment_method' => 'qris',
        ])->assertMethodNotAllowed();
        $this->actingAs($customer)->get("/bookings/{$booking->id}/payment-proof.jpg")->assertNotFound();

        $this->actingAs($customer)->get("/payment/{$booking->public_id}")
            ->assertOk()
            ->assertSee('Lunas 100%')
            ->assertSee('Pilih metode pembayaran yang tersedia')
            ->assertSee('Bayar Sekarang')
            ->assertSee('Ubah Metode Pembayaran')
            ->assertSee('snap.js')
            ->assertDontSee('Tunai Kasir')
            ->assertDontSee('DP 50%')
            ->assertDontSee('name="payment_proof"');

        $this->assertSame(BookingStatus::MenungguPembayaran, $booking->fresh()->status);
        $this->assertSame(PaymentStatus::BelumBayar, $booking->fresh()->payment_status);
        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'channel' => 'qris',
            'purpose' => 'full',
            'amount' => 110000,
            'status' => 'pending',
            'provider' => 'midtrans',
        ]);
        $this->actingAs($otherCustomer)->post('/booking', [
            'court_id' => $court->id,
            'date' => $date,
            'start_hour' => 19,
            'end_hour' => 21,
        ])->assertSessionHasErrors('start_hour');
    }

    public function test_customer_can_cancel_unpaid_booking_and_free_the_slot(): void
    {
        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'phone' => '081234567890',
        ]);

        $court = Court::query()->create([
            'name' => 'Lapangan Hijau',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);

        $date = Carbon::now('Asia/Jakarta')->addDays(2)->format('Y-m-d');

        $this->actingAs($customer)->post('/booking', [
            'court_id' => $court->id,
            'date' => $date,
            'start_hour' => 10,
            'end_hour' => 12,
        ]);

        $booking = Booking::query()->firstOrFail();

        $this->actingAs($customer)
            ->post("/history/{$booking->public_id}/cancel")
            ->assertRedirect(route('customer.history'));

        $this->assertSame(BookingStatus::Dibatalkan, $booking->fresh()->status);

        // Slot is now free for a new booking
        $this->actingAs($customer)->post('/booking', [
            'court_id' => $court->id,
            'date' => $date,
            'start_hour' => 10,
            'end_hour' => 12,
        ])->assertRedirect();

        $this->assertSame(2, Booking::query()->count());
    }

    public function test_only_active_booking_statuses_lock_slots_in_queries_and_admin_data(): void
    {
        $court = Court::query()->create([
            'name' => 'Lapangan Merah',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $date = Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d');
        $bookingService = app(BookingService::class);

        foreach (BookingStatus::cases() as $status) {
            Booking::query()->delete();
            $booking = $this->createBookingForSlot($court, $date, 18, 19, $status);
            $expectedToLockSlot = $status->locksSlot();

            $this->assertSame($expectedToLockSlot, $bookingService->hasSlotConflict($court->id, $date, 18, 19));
            $this->assertSame(
                $expectedToLockSlot,
                $bookingService->getSlotLockingBookingsFrom($date)->contains('id', $booking->id),
            );
            $this->assertSame($expectedToLockSlot, $booking->toFrontendArray()['locksSlot']);
        }
    }

    public function test_completed_and_cancelled_bookings_do_not_block_customer_slots(): void
    {
        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'phone' => '081234567890',
        ]);
        $court = Court::query()->create([
            'name' => 'Lapangan Merah',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $date = Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d');

        $this->createBookingForSlot($court, $date, 18, 21, BookingStatus::Selesai);
        $this->createBookingForSlot($court, $date, 18, 21, BookingStatus::Dibatalkan);

        $bookingService = app(BookingService::class);
        $this->assertFalse($bookingService->hasSlotConflict($court->id, $date, 18, 21));

        $this->actingAs($customer)->get('/booking')
            ->assertOk()
            ->assertViewHas('bookings', []);

        $response = $this->actingAs($customer)->post('/booking', [
            'court_id' => $court->id,
            'date' => $date,
            'start_hour' => 18,
            'end_hour' => 21,
        ]);

        $newBooking = Booking::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('customer.payment', ['bookingPublicId' => $newBooking->public_id]));
        $this->assertSame(BookingStatus::MenungguPembayaran, $newBooking->status);
        $this->assertTrue($bookingService->hasSlotConflict($court->id, $date, 18, 21));
    }

    public function test_booking_page_distinguishes_booked_and_passed_slots_using_wib(): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $this->travelTo(Carbon::parse("{$today} 18:30:00", 'Asia/Jakarta'));
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'phone' => '081234567890',
        ]);
        $court = Court::query()->create([
            'name' => 'Lapangan Merah',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);

        $this->createBookingForSlot($court, $today, 18, 19, BookingStatus::Selesai);
        $this->createBookingForSlot($court, $today, 19, 20, BookingStatus::Dikonfirmasi);

        $this->actingAs($customer)->get('/booking')
            ->assertOk()
            ->assertViewHas('bookings', function (array $bookings) use ($court): bool {
                return count($bookings) === 1
                    && $bookings[0]['courtId'] === $court->id
                    && $bookings[0]['startHour'] === 19
                    && $bookings[0]['endHour'] === 20;
            })
            ->assertSee('currentHour: 18', false)
            ->assertSee('Sudah Dipesan')
            ->assertSee('Jam Sudah Lewat')
            ->assertSee('hour <= this.currentHour', false);

        $this->actingAs($customer)->post('/booking', [
            'court_id' => $court->id,
            'date' => $today,
            'start_hour' => 18,
            'end_hour' => 19,
        ])->assertSessionHasErrors('start_hour');
    }

    public function test_last_operational_slot_ends_at_22_and_22_to_23_is_rejected(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $court = Court::query()->create([
            'name' => 'Lapangan Jam Tutup',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $date = Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d');

        $this->assertSame(range(7, 21), GorService::timeSlots());

        $this->actingAs($customer)->post('/booking', [
            'court_id' => $court->id,
            'date' => $date,
            'start_hour' => 21,
            'end_hour' => 22,
        ])->assertRedirect();

        $this->actingAs($customer)->post('/booking', [
            'court_id' => $court->id,
            'date' => $date,
            'start_hour' => 22,
            'end_hour' => 23,
        ])->assertSessionHasErrors(['start_hour', 'end_hour']);
    }

    public function test_expired_payment_hold_is_cancelled_and_releases_slot(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $court = Court::query()->create([
            'name' => 'Lapangan Hold',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $date = Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d');
        $booking = app(BookingService::class)->createOnlineBooking($customer, $court->id, $date, 10, 11);
        $this->assertNotNull($booking->expires_at);

        $this->travelTo($booking->expires_at->copy()->addMinute());
        $this->assertSame(0, app(BookingService::class)->expirePaymentHolds());
        $this->assertTrue(app(BookingService::class)->hasSlotConflict($court->id, $date, 10, 11));

        $this->travelTo($booking->expires_at->copy()->addMinutes(Booking::PAYMENT_HOLD_GRACE_MINUTES)->addSecond());
        $this->assertSame(1, app(BookingService::class)->expirePaymentHolds());

        $this->assertSame(BookingStatus::Dibatalkan, $booking->fresh()->status);
        $this->assertFalse(app(BookingService::class)->hasSlotConflict($court->id, $date, 10, 11));
    }

    public function test_customer_history_and_payment_pages_display_active_payment_countdown(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $court = Court::query()->create([
            'name' => 'Lapangan Countdown',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $date = Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d');
        $booking = app(BookingService::class)->createOnlineBooking($customer, $court->id, $date, 10, 11);
        $deadline = $booking->expires_at->copy()->timezone('Asia/Jakarta')->format('H:i');

        $this->actingAs($customer)->get('/history')
            ->assertOk()
            ->assertSee("Batas bayar pukul {$deadline} WIB")
            ->assertSee('Sisa waktu:')
            ->assertSee('window.setInterval', false);

        $this->actingAs($customer)->get("/payment/{$booking->public_id}")
            ->assertOk()
            ->assertSee("Batas bayar pukul {$deadline} WIB")
            ->assertSee('Sisa waktu:')
            ->assertSee('window.setInterval', false);
    }

    public function test_customer_history_and_payment_pages_expire_holds_before_rendering(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $court = Court::query()->create([
            'name' => 'Lapangan Hold Kadaluarsa',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $date = Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d');
        $bookingService = app(BookingService::class);
        $historyBooking = $bookingService->createOnlineBooking($customer, $court->id, $date, 10, 11);
        $paymentBooking = $bookingService->createOnlineBooking($customer, $court->id, $date, 12, 13);

        $this->travelTo($historyBooking->expires_at->copy()->addMinutes(Booking::PAYMENT_HOLD_GRACE_MINUTES)->addSecond());

        $this->actingAs($customer)->get('/history')
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertDontSee('Batas bayar pukul');
        $this->assertSame(BookingStatus::Dibatalkan, $historyBooking->fresh()->status);

        $this->actingAs($customer)->get("/payment/{$paymentBooking->public_id}")
            ->assertOk()
            ->assertSee('Pembayaran Sudah Diproses')
            ->assertSee('dibatalkan')
            ->assertDontSee('Ubah Metode Pembayaran');
        $this->assertSame(BookingStatus::Dibatalkan, $paymentBooking->fresh()->status);
    }

    public function test_rejected_payment_does_not_increase_paid_amount(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $court = Court::query()->create([
            'name' => 'Lapangan Penolakan',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $date = Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d');
        $booking = app(BookingService::class)->createOnlineBooking($customer, $court->id, $date, 10, 11);
        $booking->update(['status' => BookingStatus::MenungguVerifikasi]);
        $booking->paymentTransactions()->delete();
        $booking->paymentTransactions()->create([
            'channel' => 'manual_transfer',
            'purpose' => 'full',
            'amount' => $booking->total_price,
            'status' => 'waiting_verification',
            'provider' => 'manual',
        ]);

        app(BookingService::class)->verifyBooking($booking, $admin, 'reject');

        $this->assertSame(BookingStatus::Dibatalkan, $booking->fresh()->status);
        $this->assertSame(PaymentStatus::BelumBayar, $booking->fresh()->payment_status);
        $this->assertSame(0, $booking->fresh()->paid_amount);
        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'status' => 'rejected',
            'paid_at' => null,
        ]);
    }

    private function createBookingForSlot(
        Court $court,
        string $date,
        int $startHour,
        int $endHour,
        BookingStatus $status,
    ): Booking {
        $totalPrice = ($endHour - $startHour) * (int) $court->price_per_hour;

        return Booking::query()->create([
            'code' => 'TEST-'.str_replace('-', '', $date).'-'.$status->value,
            'user_id' => null,
            'customer_name' => 'Pelanggan Test',
            'customer_email' => 'test@example.com',
            'customer_phone' => '-',
            'court_id' => $court->id,
            'court_name' => $court->name,
            'date' => $date,
            'start_hour' => $startHour,
            'end_hour' => $endHour,
            'total_price' => $totalPrice,
            'paid_amount' => $totalPrice,
            'remaining_amount' => 0,
            'payment_scheme' => PaymentScheme::Lunas,
            'payment_status' => PaymentStatus::Lunas,
            'status' => $status,
            'booking_source' => BookingSource::Online,
        ]);
    }
}
