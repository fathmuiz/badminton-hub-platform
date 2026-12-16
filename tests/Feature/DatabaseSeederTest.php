<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Court;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\BookingAnalyticsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_the_three_named_courts_without_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::query()->where('email', 'not like', '%@gmail.com')->count());
        $this->assertSame(
            [],
            User::query()->whereNotIn('role', [UserRole::Admin->value, UserRole::Customer->value])
                ->pluck('role')->unique()->all(),
        );
        $this->assertDatabaseHas('users', [
            'email' => 'hendra.wijaya@gmail.com',
            'role' => UserRole::Admin->value,
        ]);

        $this->assertSame(
            ['Lapangan Merah', 'Lapangan Hijau', 'Lapangan Biru'],
            Court::query()->orderBy('id')->pluck('name')->all(),
        );
        $this->assertSame(3, Court::query()->where('is_active', true)->count());
        $this->assertSame(
            [55000, 55000, 55000],
            Court::query()->orderBy('id')->pluck('price_per_hour')->all(),
        );
        $this->assertSame(
            ['Lapangan Biru', 'Lapangan Hijau', 'Lapangan Merah'],
            Booking::query()->select('court_name')->distinct()->orderBy('court_name')->pluck('court_name')->all(),
        );

        $this->assertDatabaseMissing('payment_transactions', [
            'status' => 'waiting_verification',
            'channel' => 'manual_transfer',
        ]);

        $firstRunCounts = [
            Court::query()->count(),
            User::query()->count(),
            Booking::query()->count(),
        ];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($firstRunCounts, [
            Court::query()->count(),
            User::query()->count(),
            Booking::query()->count(),
        ]);
    }

    public function test_seeded_bookings_have_realistic_volume_statuses_payments_and_no_overlaps(): void
    {
        $this->seed(DatabaseSeeder::class);

        $today = now('Asia/Jakarta')->startOfDay();
        $bookings = Booking::query()
            ->orderBy('date')
            ->orderBy('court_id')
            ->orderBy('start_hour')
            ->get();

        $this->assertGreaterThanOrEqual(45, $bookings->count());
        $this->assertLessThanOrEqual(60, $bookings->count());
        $this->assertSame(
            0,
            Booking::query()->whereDate('date', '<', $today->copy()->subDays(21))->count(),
        );
        $this->assertSame(
            0,
            Booking::query()->whereDate('date', '>', $today->copy()->addDays(5))->count(),
        );
        $this->assertSame(5, Booking::query()->where('status', BookingStatus::MenungguPembayaran->value)->count());
        $this->assertSame(5, Booking::query()->where('status', BookingStatus::Dibatalkan->value)->count());
        $this->assertSame(
            2,
            Booking::query()
                ->whereDate('date', $today)
                ->where('status', BookingStatus::MenungguPembayaran->value)
                ->where('expires_at', '>', now('Asia/Jakarta'))
                ->count(),
        );

        $successfulBookings = Booking::query()
            ->whereIn('status', [BookingStatus::Dikonfirmasi->value, BookingStatus::Selesai->value])
            ->count();
        $successRate = $successfulBookings * 100 / $bookings->count();
        $this->assertGreaterThanOrEqual(80, $successRate);
        $this->assertLessThanOrEqual(85, $successRate);
        $this->assertSame(
            2,
            PaymentTransaction::query()->where('status', 'expired')->count(),
        );

        $onlineSuccessfulBookings = Booking::query()
            ->where('booking_source', BookingSource::Online->value)
            ->whereIn('status', [BookingStatus::Dikonfirmasi->value, BookingStatus::Selesai->value])
            ->get();
        $settledTransactions = PaymentTransaction::query()
            ->whereIn('booking_id', $onlineSuccessfulBookings->modelKeys())
            ->where('channel', 'qris')
            ->where('provider', 'midtrans')
            ->where('status', 'settlement')
            ->whereNotNull('provider_order_id')
            ->with('booking')
            ->get();

        $this->assertCount($onlineSuccessfulBookings->count(), $settledTransactions);

        $month = now('Asia/Jakarta');
        $expectedMonthlyRevenue = PaymentTransaction::query()
            ->whereIn('status', PaymentTransaction::SETTLED_STATUSES)
            ->whereBetween('paid_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->sum('amount');
        $this->assertSame(
            (int) $expectedMonthlyRevenue,
            app(BookingAnalyticsService::class)->dashboardSummary()['monthlyRevenue'],
        );

        foreach ($settledTransactions as $transaction) {
            $this->assertSame($transaction->booking->order_id, $transaction->provider_order_id);
        }

        $lastEndByCourtAndDate = [];
        foreach ($bookings as $booking) {
            $this->assertSame(
                Court::PRICE_PER_HOUR * ($booking->end_hour - $booking->start_hour),
                $booking->total_price,
            );

            $slotKey = $booking->court_id.'-'.$booking->date->format('Y-m-d');
            if (isset($lastEndByCourtAndDate[$slotKey])) {
                $this->assertGreaterThanOrEqual($lastEndByCourtAndDate[$slotKey], $booking->start_hour);
            }

            $lastEndByCourtAndDate[$slotKey] = $booking->end_hour;
        }
    }

    public function test_production_seeder_does_not_create_sample_accounts_or_bookings(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'production');

        app(DatabaseSeeder::class)->run();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('courts', 3);
    }

    public function test_customer_schedule_lists_all_three_named_courts(): void
    {
        $customer = User::factory()->create();

        foreach (['Lapangan Merah', 'Lapangan Hijau', 'Lapangan Biru'] as $name) {
            Court::query()->create([
                'name' => $name,
                'price_per_hour' => 55000,
                'is_active' => true,
            ]);
        }

        $response = $this->actingAs($customer)->get('/booking');

        $response->assertOk();
        $response->assertSee('Lapangan Merah');
        $response->assertSee('Lapangan Hijau');
        $response->assertSee('Lapangan Biru');
    }
}
