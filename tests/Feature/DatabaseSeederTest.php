<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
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
