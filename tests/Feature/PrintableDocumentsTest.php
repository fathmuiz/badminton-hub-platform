<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentScheme;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Court;
use App\Models\PaymentTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrintableDocumentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_report_print_view_contains_text_data_a4_layout_and_occupancy(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $court = Court::query()->create([
            'name' => 'Lapangan Merah',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $date = Carbon::now('Asia/Jakarta')->format('Y-m-d');
        $booking = $this->createPaidBooking($customer, $court, $date, 10, 12, 'PRINT-REPORT-001', 'qris');

        $response = $this->actingAs($admin)->get(route('admin.reports.print', [
            'mode' => 'daily',
            'date' => $date,
        ]));

        $response->assertOk()
            ->assertSee('Hall GOR Badminton Lebah')
            ->assertSee('Jl. Raden Fatah Gg. Masjid II')
            ->assertSee('Ciledug, Kota Tangerang')
            ->assertSee('Laporan Pendapatan &amp; Okupansi', false)
            ->assertSee($booking->code)
            ->assertSee('QRIS')
            ->assertSee('Rp 110.000')
            ->assertSee('13,3%')
            ->assertSee('A4 landscape')
            ->assertSee('table-header-group')
            ->assertDontSee('<canvas', false)
            ->assertDontSee('<img', false);
    }

    public function test_customer_and_admin_can_open_text_based_booking_receipt_and_other_customers_cannot(): void
    {
        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'name' => 'Pelanggan Receipt',
            'email' => 'pelanggan.receipt@gmail.com',
        ]);
        $otherCustomer = User::factory()->create(['role' => UserRole::Customer]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $court = Court::query()->create([
            'name' => 'Lapangan Hijau',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $booking = $this->createPaidBooking(
            $customer,
            $court,
            Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d'),
            13,
            14,
            'PRINT-RECEIPT-001',
            'cash',
        );

        $customerResponse = $this->actingAs($customer)->get(route('customer.history.receipt', $booking->public_id));
        $customerResponse->assertOk()
            ->assertSee($booking->code)
            ->assertSee('Pelanggan Receipt')
            ->assertSee('pelanggan.receipt@gmail.com')
            ->assertSee('Lapangan Hijau')
            ->assertSee('Tunai Kasir')
            ->assertSee('LUNAS')
            ->assertSee('Rp 55.000 / jam')
            ->assertSee('Rp 55.000')
            ->assertSee('A4 portrait')
            ->assertDontSee('<img', false)
            ->assertDontSee('<canvas', false);

        $this->actingAs($customer)
            ->get(route('customer.history.detail', $booking->public_id))
            ->assertOk()
            ->assertSee($booking->code);

        $this->actingAs($customer)
            ->get(route('customer.history.detail', $booking->id))
            ->assertNotFound();

        $this->actingAs($otherCustomer)
            ->get(route('customer.history.detail', $booking->public_id))
            ->assertNotFound();

        $this->actingAs($otherCustomer)
            ->get(route('customer.history.receipt', $booking->public_id))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('admin.bookings.receipt', $booking->id))
            ->assertOk()
            ->assertSee($booking->code)
            ->assertSee('Tunai Kasir');
    }

    private function createPaidBooking(
        User $customer,
        Court $court,
        string $date,
        int $startHour,
        int $endHour,
        string $code,
        string $channel,
    ): Booking {
        $totalPrice = ($endHour - $startHour) * (int) $court->price_per_hour;
        $booking = Booking::query()->create([
            'code' => $code,
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone ?: '081234567890',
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
            'status' => BookingStatus::Dikonfirmasi,
            'booking_source' => BookingSource::Online,
        ]);

        PaymentTransaction::query()->create([
            'booking_id' => $booking->id,
            'channel' => $channel,
            'purpose' => 'full',
            'amount' => $totalPrice,
            'status' => 'paid',
            'provider' => 'manual',
            'paid_at' => Carbon::parse("{$date} 09:00:00", 'Asia/Jakarta'),
        ]);

        return $booking;
    }
}
