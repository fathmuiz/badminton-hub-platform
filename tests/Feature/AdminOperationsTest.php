<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentScheme;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\BackupLog;
use App\Models\Booking;
use App\Models\Court;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\BackupService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'phone' => '081234567890',
        ]);
    }

    private function createConfirmedBooking(
        Court $court,
        string $date,
        int $startHour,
        int $endHour,
        PaymentStatus $paymentStatus,
    ): Booking {
        $totalPrice = ($endHour - $startHour) * (int) $court->price_per_hour;
        $paidAmount = match ($paymentStatus) {
            PaymentStatus::Lunas => $totalPrice,
            PaymentStatus::BelumBayar => 0,
        };
        $sequence = Booking::query()->count() + 1;

        return Booking::query()->create([
            'code' => 'LB-'.str_replace('-', '', $date).'-'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'user_id' => null,
            'customer_name' => 'Pelanggan Tes',
            'customer_email' => '-',
            'customer_phone' => '081234567890',
            'court_id' => $court->id,
            'court_name' => $court->name,
            'date' => $date,
            'start_hour' => $startHour,
            'end_hour' => $endHour,
            'total_price' => $totalPrice,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $totalPrice - $paidAmount,
            'payment_scheme' => PaymentScheme::Lunas,
            'payment_status' => $paymentStatus,
            'status' => BookingStatus::Dikonfirmasi,
            'booking_source' => BookingSource::Offline,
        ]);
    }

    public function test_admin_dashboard_shows_todays_paid_schedule_and_empty_state(): void
    {
        $admin = $this->createAdmin();
        $court = Court::query()->create([
            'name' => 'Lapangan Merah',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);

        $this->travelTo(Carbon::parse('2026-12-14 10:30:00', 'Asia/Jakarta'));
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $playing = $this->createConfirmedBooking($court, $today, 9, 11, PaymentStatus::Lunas);
        $playing->update(['customer_name' => 'Pelanggan Sedang Bermain']);
        $upcoming = $this->createConfirmedBooking($court, $today, 13, 14, PaymentStatus::Lunas);
        $upcoming->update(['customer_name' => 'Pelanggan Akan Bermain']);
        $past = $this->createConfirmedBooking($court, $today, 8, 9, PaymentStatus::Lunas);
        $past->update(['customer_name' => 'Booking Sudah Lewat']);
        $unpaid = $this->createConfirmedBooking($court, $today, 15, 16, PaymentStatus::BelumBayar);
        $unpaid->update(['customer_name' => 'Booking Belum Lunas']);
        $unverified = $this->createConfirmedBooking($court, $today, 16, 17, PaymentStatus::Lunas);
        $unverified->update([
            'customer_name' => 'Booking Belum Diverifikasi',
            'status' => BookingStatus::MenungguVerifikasi,
        ]);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Jadwal Bermain Hari Ini')
            ->assertSee('Pelanggan Sedang Bermain')
            ->assertSee('Sedang bermain')
            ->assertSee('Pelanggan Akan Bermain')
            ->assertSee('Akan bermain')
            ->assertViewHas('todayScheduleBookings', fn ($bookings): bool => $bookings->pluck('customer_name')->all() === [
                'Pelanggan Sedang Bermain',
                'Pelanggan Akan Bermain',
            ]);

        $playing->delete();
        $upcoming->delete();

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Tidak ada jadwal bermain untuk sisa hari ini.')
            ->assertSee('Booking lunas yang dikonfirmasi akan muncul di sini.');
    }

    public function test_admin_can_manage_courts_crud_and_toggle(): void
    {
        $admin = $this->createAdmin();

        $createRes = $this->actingAs($admin)->postJson('/admin/courts', [
            'name' => 'Lapangan Merah',
            'price_per_hour' => 55000,
            'description' => 'Karpet merah',
        ]);

        $createRes->assertCreated()->assertJsonPath('court.name', 'Lapangan Merah');
        $courtId = $createRes->json('court.id');

        $this->actingAs($admin)->putJson("/admin/courts/{$courtId}", [
            'name' => 'Lapangan Hijau',
            'price_per_hour' => 55000,
            'description' => 'Updated',
        ])->assertOk()->assertJsonPath('court.pricePerHour', 55000);

        $this->actingAs($admin)->patchJson("/admin/courts/{$courtId}/toggle")
            ->assertOk()
            ->assertJsonPath('court.isActive', false);

        $this->actingAs($admin)->deleteJson("/admin/courts/{$courtId}")
            ->assertOk();

        $this->assertSoftDeleted('courts', ['id' => $courtId]);
    }

    public function test_admin_can_create_offline_booking_verify_and_complete(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create(['role' => UserRole::Customer, 'phone' => '081211112222']);
        $court = Court::query()->create([
            'name' => 'Lapangan Merah',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);

        $date = Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d');

        // 1. Offline booking paid in full
        $offlineRes = $this->actingAs($admin)->postJson('/admin/schedule/offline-booking', [
            'court_id' => $court->id,
            'date' => $date,
            'start_hour' => 9,
            'end_hour' => 11,
            'customer_name' => 'Pak Joko',
            'customer_phone' => '081299998888',
            'payment_type' => 'lunas',
        ]);

        $offlineRes->assertCreated()
            ->assertJsonPath('booking.bookingSource', 'offline')
            ->assertJsonPath('booking.paidAmount', 110000)
            ->assertJsonPath('booking.remainingAmount', 0)
            ->assertJsonPath('booking.paymentStatus', 'lunas');

        $offlineId = $offlineRes->json('booking.id');
        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $offlineId,
            'channel' => 'cash',
            'purpose' => 'full',
            'amount' => 110000,
            'status' => 'paid',
        ]);

        // Overlapping offline booking must fail
        $this->actingAs($admin)->postJson('/admin/schedule/offline-booking', [
            'court_id' => $court->id,
            'date' => $date,
            'start_hour' => 10,
            'end_hour' => 12,
            'customer_name' => 'Bentrok',
            'customer_phone' => '081299998889',
            'payment_type' => 'lunas',
        ])->assertUnprocessable();

        $this->actingAs($admin)->postJson("/admin/bookings/{$offlineId}/settle")
            ->assertNotFound();
        $this->assertSame(1, PaymentTransaction::query()->where('booking_id', $offlineId)->where('status', 'paid')->count());

        // 2. Verify pending online booking
        $onlineBooking = Booking::query()->create([
            'code' => 'LB-'.str_replace('-', '', $date).'-999',
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'court_id' => $court->id,
            'court_name' => $court->name,
            'date' => $date,
            'start_hour' => 14,
            'end_hour' => 16,
            'total_price' => 160000,
            'paid_amount' => 160000,
            'remaining_amount' => 0,
            'payment_scheme' => PaymentScheme::Lunas,
            'payment_status' => PaymentStatus::Lunas,
            'status' => BookingStatus::MenungguVerifikasi,
            'booking_source' => BookingSource::Online,
        ]);
        PaymentTransaction::query()->create([
            'booking_id' => $onlineBooking->id,
            'channel' => 'manual_transfer',
            'purpose' => 'full',
            'amount' => 160000,
            'status' => 'waiting_verification',
            'provider' => 'manual',
        ]);

        $this->actingAs($admin)->postJson("/admin/bookings/{$onlineBooking->id}/verify", [
            'action' => 'approve',
        ])->assertOk()->assertJsonPath('booking.status', 'dikonfirmasi');

        $this->travelTo(Carbon::parse("{$date} 16:15:00", 'Asia/Jakarta'));
        $this->actingAs($admin)->postJson("/admin/bookings/{$onlineBooking->id}/complete")
            ->assertOk()
            ->assertJsonPath('booking.status', 'selesai');
    }

    public function test_paid_two_and_three_hour_bookings_complete_after_their_end_hour_and_grace_period(): void
    {
        $admin = $this->createAdmin();
        $twoHourCourt = Court::query()->create([
            'name' => 'Lapangan Dua Jam',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $threeHourCourt = Court::query()->create([
            'name' => 'Lapangan Tiga Jam',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $date = '2026-12-11';
        $twoHourBooking = $this->createConfirmedBooking($twoHourCourt, $date, 17, 19, PaymentStatus::Lunas);
        $threeHourBooking = $this->createConfirmedBooking($threeHourCourt, $date, 17, 20, PaymentStatus::Lunas);

        $this->travelTo(Carbon::parse("{$date} 18:30:00", 'Asia/Jakarta'));
        $this->actingAs($admin)->get('/admin/bookings')->assertOk();
        $this->assertSame(BookingStatus::Dikonfirmasi, $twoHourBooking->fresh()->status);
        $this->assertSame(BookingStatus::Dikonfirmasi, $threeHourBooking->fresh()->status);

        $this->travelTo(Carbon::parse("{$date} 19:14:59", 'Asia/Jakarta'));
        $this->actingAs($admin)->get('/admin/schedule')->assertOk();
        $this->assertSame(BookingStatus::Dikonfirmasi, $twoHourBooking->fresh()->status);
        $this->assertSame(BookingStatus::Dikonfirmasi, $threeHourBooking->fresh()->status);

        $this->travelTo(Carbon::parse("{$date} 19:15:00", 'Asia/Jakarta'));
        $this->actingAs($admin)->get('/admin/bookings')->assertOk();
        $this->assertSame(BookingStatus::Selesai, $twoHourBooking->fresh()->status);
        $this->assertSame(BookingStatus::Dikonfirmasi, $threeHourBooking->fresh()->status);

        $this->travelTo(Carbon::parse("{$date} 20:14:59", 'Asia/Jakarta'));
        $this->actingAs($admin)->get('/admin/schedule')->assertOk();
        $this->assertSame(BookingStatus::Dikonfirmasi, $threeHourBooking->fresh()->status);

        $this->travelTo(Carbon::parse("{$date} 20:15:00", 'Asia/Jakarta'));
        $this->actingAs($admin)->get('/admin/bookings')->assertOk();
        $this->assertSame(BookingStatus::Selesai, $threeHourBooking->fresh()->status);
    }

    public function test_admin_cannot_manually_complete_before_end_hour_and_grace_period(): void
    {
        $admin = $this->createAdmin();
        $court = Court::query()->create([
            'name' => 'Lapangan Manual Selesai',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $date = Carbon::now('Asia/Jakarta')->format('Y-m-d');
        $booking = $this->createConfirmedBooking($court, $date, 18, 19, PaymentStatus::Lunas);

        $this->travelTo(Carbon::parse("{$date} 19:14:59", 'Asia/Jakarta'));
        $this->actingAs($admin)
            ->postJson("/admin/bookings/{$booking->id}/complete")
            ->assertUnprocessable();
        $this->assertSame(BookingStatus::Dikonfirmasi, $booking->fresh()->status);

        $this->travelTo(Carbon::parse("{$date} 19:15:00", 'Asia/Jakarta'));
        $this->actingAs($admin)
            ->postJson("/admin/bookings/{$booking->id}/complete")
            ->assertOk()
            ->assertJsonPath('booking.status', 'selesai');
    }

    public function test_offline_booking_rejects_past_slots_today_but_allows_them_tomorrow(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-13 23:40:00', 'Asia/Jakarta'));

        try {
            $admin = $this->createAdmin();
            $court = Court::query()->create([
                'name' => 'Lapangan Uji Waktu',
                'price_per_hour' => 55000,
                'is_active' => true,
            ]);
            $bookingDetails = [
                'court_id' => $court->id,
                'customer_name' => 'Pelanggan Uji Waktu',
                'customer_phone' => '081234567890',
                'payment_type' => 'lunas',
            ];

            foreach ([7, 21] as $startHour) {
                $this->actingAs($admin)->postJson('/admin/schedule/offline-booking', [
                    ...$bookingDetails,
                    'date' => '2026-12-13',
                    'start_hour' => $startHour,
                    'end_hour' => $startHour + 1,
                ])->assertUnprocessable()
                    ->assertJsonPath('errors.start_hour.0', 'Jam bermain yang dipilih sudah terlewat.');
            }

            $this->actingAs($admin)->postJson('/admin/schedule/offline-booking', [
                ...$bookingDetails,
                'date' => '2026-12-12',
                'start_hour' => 21,
                'end_hour' => 22,
            ])->assertUnprocessable()
                ->assertJsonPath('errors.start_hour.0', 'Jam bermain yang dipilih sudah terlewat.');

            $this->assertDatabaseCount('bookings', 0);

            foreach ([7, 21] as $startHour) {
                $this->actingAs($admin)->postJson('/admin/schedule/offline-booking', [
                    ...$bookingDetails,
                    'date' => '2026-12-14',
                    'start_hour' => $startHour,
                    'end_hour' => $startHour + 1,
                ])->assertCreated();
            }

            $this->assertDatabaseCount('bookings', 2);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_offline_schedule_rejects_a_booking_ending_after_closing_time(): void
    {
        $admin = $this->createAdmin();
        $court = Court::query()->create([
            'name' => 'Lapangan Jam Tutup Admin',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->postJson('/admin/schedule/offline-booking', [
            'court_id' => $court->id,
            'date' => Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d'),
            'start_hour' => 21,
            'end_hour' => 23,
            'customer_name' => 'Pelanggan Tutup',
            'customer_phone' => '081234567890',
            'payment_type' => 'lunas',
        ])->assertUnprocessable();
    }

    public function test_offline_booking_rejects_dp_and_unpaid_booking_gets_a_fifteen_minute_hold(): void
    {
        $admin = $this->createAdmin();
        $court = Court::query()->create([
            'name' => 'Lapangan Hold Offline',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $bookingData = [
            'court_id' => $court->id,
            'date' => Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d'),
            'start_hour' => 10,
            'end_hour' => 11,
            'customer_name' => 'Pelanggan Offline',
            'customer_phone' => '081234567890',
        ];

        $this->actingAs($admin)->postJson('/admin/schedule/offline-booking', [
            ...$bookingData,
            'payment_type' => 'dp',
        ])->assertUnprocessable()->assertJsonValidationErrors('payment_type');

        $createdAt = Carbon::now('Asia/Jakarta');
        $response = $this->actingAs($admin)->postJson('/admin/schedule/offline-booking', [
            ...$bookingData,
            'payment_type' => 'belum_bayar',
        ])->assertCreated()
            ->assertJsonPath('booking.paymentStatus', 'belum_bayar')
            ->assertJsonPath('booking.status', 'menunggu_pembayaran');

        $booking = Booking::query()->findOrFail($response->json('booking.id'));
        $this->assertNotNull($booking->expires_at);
        $this->assertLessThanOrEqual(
            30,
            abs($booking->expires_at->timestamp - $createdAt->copy()->addMinutes(15)->timestamp),
        );
        $this->assertSame(0, $booking->paid_amount);
        $this->assertSame(55000, $booking->remaining_amount);
        $this->assertDatabaseMissing('payment_transactions', ['booking_id' => $booking->id]);
    }

    public function test_overdue_unpaid_bookings_stay_active_and_show_admin_warning(): void
    {
        $admin = $this->createAdmin();
        $court = Court::query()->create([
            'name' => 'Lapangan Belum Lunas',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $date = '2026-12-11';
        $unpaidBooking = $this->createConfirmedBooking($court, $date, 16, 18, PaymentStatus::BelumBayar);
        $anotherUnpaidBooking = $this->createConfirmedBooking($court, $date, 18, 19, PaymentStatus::BelumBayar);

        $this->travelTo(Carbon::parse("{$date} 19:16:00", 'Asia/Jakarta'));
        $response = $this->actingAs($admin)->get('/admin/bookings')->assertOk();

        $this->assertSame(BookingStatus::Dikonfirmasi, $unpaidBooking->fresh()->status);
        $this->assertSame(BookingStatus::Dikonfirmasi, $anotherUnpaidBooking->fresh()->status);
        $response->assertSee('Lewat Jadwal - Belum Lunas');
        $this->actingAs($admin)
            ->postJson("/admin/bookings/{$unpaidBooking->id}/complete")
            ->assertUnprocessable();
        $this->assertSame(BookingStatus::Dikonfirmasi, $unpaidBooking->fresh()->status);
        $this->actingAs($admin)->postJson("/admin/bookings/{$unpaidBooking->id}/settle")
            ->assertNotFound();
    }

    public function test_admin_can_cancel_a_booking_as_no_show(): void
    {
        $admin = $this->createAdmin();
        $court = Court::query()->create([
            'name' => 'Lapangan No-Show',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $booking = $this->createConfirmedBooking(
            $court,
            '2026-12-11',
            18,
            20,
            PaymentStatus::Lunas,
        );

        $this->actingAs($admin)
            ->postJson("/admin/bookings/{$booking->id}/cancel")
            ->assertOk()
            ->assertJsonPath('booking.status', 'dibatalkan');

        $this->assertSame(BookingStatus::Dibatalkan, $booking->fresh()->status);
        $this->assertStringContainsString('No-Show', $booking->fresh()->admin_notes);
    }

    public function test_admin_can_download_a_full_database_backup_with_schema_and_all_table_data(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'phone' => '081234567891',
        ]);
        $court = Court::query()->create([
            'name' => 'Lapangan Merah',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $booking = Booking::query()->create([
            'code' => 'BACKUP-BOOKING-001',
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'court_id' => $court->id,
            'court_name' => $court->name,
            'date' => '2026-12-20',
            'start_hour' => 10,
            'end_hour' => 11,
            'total_price' => 55000,
            'paid_amount' => 55000,
            'remaining_amount' => 0,
            'payment_scheme' => PaymentScheme::Lunas,
            'payment_status' => PaymentStatus::Lunas,
            'status' => BookingStatus::Dikonfirmasi,
            'booking_source' => BookingSource::Online,
        ]);
        PaymentTransaction::query()->create([
            'booking_id' => $booking->id,
            'channel' => 'qris',
            'purpose' => 'full',
            'amount' => 55000,
            'status' => 'paid',
            'provider' => 'manual',
            'paid_at' => Carbon::parse('2026-12-19 09:00:00', 'Asia/Jakarta'),
        ]);

        $response = $this->actingAs($admin)->post('/admin/backup/export');
        $response->assertOk()->assertDownload();
        $this->assertStringContainsString('backup_gor_lebah_', (string) $response->headers->get('content-disposition'));

        $archive = json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR);
        $tables = $archive['payload']['tables'];
        foreach (['users', 'courts', 'bookings', 'payment_transactions', 'backup_logs', 'migrations'] as $table) {
            $this->assertArrayHasKey($table, $tables);
            $this->assertArrayHasKey('columns', $tables[$table]['schema']);
            $this->assertArrayHasKey('indexes', $tables[$table]['schema']);
            $this->assertArrayHasKey('foreign_keys', $tables[$table]['schema']);
        }
        $this->assertNotEmpty($tables['users']['rows']);
        $this->assertNotEmpty($tables['courts']['rows']);
        $this->assertSame('BACKUP-BOOKING-001', $tables['bookings']['rows'][0]['code']);
        $this->assertSame($booking->id, $tables['payment_transactions']['rows'][0]['booking_id']);

        $log = BackupLog::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^backup_gor_lebah_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}(?:_\d+)?\.json$/', $log->filename);
        Storage::disk('local')->assertExists($log->file_path);
        $this->actingAs($admin)->get("/admin/backup/{$log->id}/download")->assertOk();
    }

    public function test_admin_can_restore_all_data_after_a_safety_backup_is_created(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'phone' => '081234567892',
        ]);
        $court = Court::query()->create([
            'name' => 'Lapangan Hijau',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $booking = Booking::query()->create([
            'code' => 'RESTORE-BOOKING-001',
            'user_id' => $customer->id,
            'customer_name' => 'Nama Sebelum Backup',
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'court_id' => $court->id,
            'court_name' => $court->name,
            'date' => '2026-12-21',
            'start_hour' => 11,
            'end_hour' => 12,
            'total_price' => 55000,
            'paid_amount' => 55000,
            'remaining_amount' => 0,
            'payment_scheme' => PaymentScheme::Lunas,
            'payment_status' => PaymentStatus::Lunas,
            'status' => BookingStatus::Dikonfirmasi,
            'booking_source' => BookingSource::Online,
        ]);
        PaymentTransaction::query()->create([
            'booking_id' => $booking->id,
            'channel' => 'cash',
            'purpose' => 'full',
            'amount' => 55000,
            'status' => 'paid',
            'provider' => 'manual',
            'paid_at' => Carbon::parse('2026-12-20 10:00:00', 'Asia/Jakarta'),
        ]);

        $initialBackup = app(BackupService::class)->createBackup($admin);
        $backupContent = Storage::disk('local')->get($initialBackup->file_path);
        $booking->update(['customer_name' => 'Nama Berubah Setelah Backup']);
        PaymentTransaction::query()->where('booking_id', $booking->id)->delete();

        $response = $this->actingAs($admin)->post('/admin/backup/restore', [
            'backup_file' => UploadedFile::fake()->createWithContent('backup.json', $backupContent),
            'confirmation' => 'RESTORE',
        ]);

        $response->assertRedirect(route('admin.backup'))->assertSessionHas('success_message');
        $this->assertSame('Nama Sebelum Backup', $booking->fresh()->customer_name);
        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'channel' => 'cash',
            'status' => 'paid',
        ]);
        $this->assertTrue(Storage::disk('local')->exists($initialBackup->file_path));
        $this->assertTrue(BackupLog::query()->where('status', 'Safety Restore')->exists());
        $this->assertSame($customer->id, $booking->fresh()->user_id);
        $this->assertSame($booking->id, $booking->fresh()->paymentTransactions()->firstOrFail()->booking_id);
    }

    public function test_invalid_backup_is_rejected_before_any_safety_backup_or_restore(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $court = Court::query()->create([
            'name' => 'Lapangan Biru',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get('/admin/backup');
        $invalidArchive = json_encode([
            'checksum' => str_repeat('0', 64),
            'payload' => ['format' => 'gor-lebah-database-backup'],
        ], JSON_THROW_ON_ERROR);

        $this->actingAs($admin)->post('/admin/backup/restore', [
            'backup_file' => UploadedFile::fake()->createWithContent('broken.json', $invalidArchive),
            'confirmation' => 'RESTORE',
        ])->assertSessionHasErrors('backup_file');

        $this->assertSame(0, BackupLog::query()->count());
        $this->assertDatabaseHas('courts', ['id' => $court->id, 'name' => 'Lapangan Biru']);
        $this->assertSame([], Storage::disk('local')->allFiles('backups'));
    }

    public function test_admin_pages_render_successfully(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/courts')->assertOk();
        $this->actingAs($admin)->get('/admin/schedule')
            ->assertOk()
            ->assertSee('Booking Offline')
            ->assertSee('Simpan Booking Offline')
            ->assertDontSee('Jadwal Lapangan');
        $this->actingAs($admin)->get('/admin/bookings')->assertOk();
        $this->actingAs($admin)->get('/admin/customers')->assertOk();
        $this->actingAs($admin)->get('/admin/reports')->assertOk();
        $this->actingAs($admin)->get('/admin/backup')->assertOk();
        $this->actingAs($admin)->get('/admin/profile')->assertOk();
    }
}
