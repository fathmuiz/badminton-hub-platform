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
use App\Services\BookingAnalyticsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_revenue_periods_follow_payment_paid_at_instead_of_booking_date(): void
    {
        $court = Court::query()->create([
            'name' => 'Lapangan Laporan',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $previousMonth = Carbon::now('Asia/Jakarta')->subMonth()->toDateString();

        $bookingPaidThisMonth = $this->createBooking($court, $previousMonth, 'LB-PAID-THIS-MONTH', 120000);
        PaymentTransaction::query()->create([
            'booking_id' => $bookingPaidThisMonth->id,
            'channel' => 'cash',
            'purpose' => 'full',
            'amount' => 120000,
            'status' => 'paid',
            'paid_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $bookingPaidLastMonth = $this->createBooking($court, $today, 'LB-PAID-LAST-MONTH');
        PaymentTransaction::query()->create([
            'booking_id' => $bookingPaidLastMonth->id,
            'channel' => 'manual_transfer',
            'purpose' => 'full',
            'amount' => 55000,
            'status' => 'paid',
            'paid_at' => Carbon::now('Asia/Jakarta')->subMonth(),
        ]);

        $analytics = app(BookingAnalyticsService::class);
        $summary = $analytics->dashboardSummary();
        $data = $analytics->analyticsData();

        $this->assertSame(120000, $summary['monthlyRevenue']);
        $this->assertSame(120000, $data['daily'][6]['revenue']);
        $this->assertSame(120000, $data['monthly'][5]['revenue']);
    }

    public function test_admin_report_exposes_paid_transactions_with_their_received_date(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $court = Court::query()->create([
            'name' => 'Lapangan Laporan Admin',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $booking = $this->createBooking($court, Carbon::now('Asia/Jakarta')->subDays(2)->toDateString(), 'LB-REPORT-PAID');
        $paidAt = Carbon::now('Asia/Jakarta');
        PaymentTransaction::query()->create([
            'booking_id' => $booking->id,
            'channel' => 'qris',
            'purpose' => 'full',
            'amount' => 55000,
            'status' => 'paid',
            'paid_at' => $paidAt,
            'provider' => 'midtrans',
        ]);

        $this->actingAs($admin)->get('/admin/reports')
            ->assertOk()
            ->assertViewHas('paymentTransactions', function (array $transactions) use ($paidAt): bool {
                return count($transactions) === 1
                    && $transactions[0]['paidDate'] === $paidAt->toDateString()
                    && $transactions[0]['channel'] === 'qris';
            });
    }

    private function createBooking(Court $court, string $date, string $code, int $totalPrice = 55000): Booking
    {
        return Booking::query()->create([
            'code' => $code,
            'user_id' => null,
            'customer_name' => 'Pelanggan Laporan',
            'customer_email' => '-',
            'customer_phone' => '-',
            'court_id' => $court->id,
            'court_name' => $court->name,
            'date' => $date,
            'start_hour' => 10,
            'end_hour' => 11,
            'total_price' => $totalPrice,
            'paid_amount' => $totalPrice,
            'remaining_amount' => 0,
            'payment_scheme' => PaymentScheme::Lunas,
            'payment_status' => PaymentStatus::Lunas,
            'status' => BookingStatus::Dikonfirmasi,
            'booking_source' => BookingSource::Online,
        ]);
    }
}
