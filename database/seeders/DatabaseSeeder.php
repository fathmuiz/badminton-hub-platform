<?php

namespace Database\Seeders;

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
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $hasExistingData = User::query()->exists() || Court::query()->exists();

        $now = Carbon::now('Asia/Jakarta');

        // 1. Courts
        $courtA = Court::query()->firstOrCreate(
            ['name' => 'Lapangan Merah'],
            [
                'price_per_hour' => Court::PRICE_PER_HOUR,
                'description' => 'Karpet vinyl merah berdaya cengkeram tinggi dengan jarak antar lapangan yang nyaman.',
                'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.37.jpeg',
                'is_active' => true,
            ],
        );

        $courtB = Court::query()->firstOrCreate(
            ['name' => 'Lapangan Hijau'],
            [
                'price_per_hour' => Court::PRICE_PER_HOUR,
                'description' => 'Karpet vinyl hijau di posisi tengah arena dengan sirkulasi udara lega dan net kompetisi.',
                'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.40.jpeg',
                'is_active' => true,
            ],
        );

        $courtC = Court::query()->firstOrCreate(
            ['name' => 'Lapangan Biru'],
            [
                'price_per_hour' => Court::PRICE_PER_HOUR,
                'description' => 'Karpet vinyl biru standar kompetisi dengan pencahayaan LED merata dan garis presisi.',
                'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.39.jpeg',
                'is_active' => true,
            ],
        );

        if ($hasExistingData || app()->environment('production')) {
            return;
        }

        // 2. Demo & Sample Users
        $andi = User::query()->create([
            'name' => 'Andi Pratama',
            'email' => 'andi.pratama@gmail.com',
            'phone' => '08111222333',
            'password' => Hash::make('password'),
            'role' => UserRole::Customer,
            'joined_at' => '2025-03-01',
            'email_verified_at' => $now,
        ]);

        $admin = User::query()->create([
            'name' => 'Admin Lebah Badminton',
            'email' => 'admin.lebahbadminton@gmail.com',
            'phone' => '081234567890',
            'password' => Hash::make('admin123'),
            'role' => UserRole::Admin,
            'joined_at' => '2024-01-01',
            'email_verified_at' => $now,
        ]);

        $hendra = User::query()->create([
            'name' => 'H. Hendra Wijaya',
            'email' => 'hendra.wijaya@gmail.com',
            'phone' => '081298765432',
            'password' => Hash::make('admin123'),
            'role' => UserRole::Admin,
            'joined_at' => '2023-06-01',
            'email_verified_at' => $now,
        ]);

        $budi = User::query()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@gmail.com',
            'phone' => '08123456789',
            'password' => Hash::make('password123'),
            'role' => UserRole::Customer,
            'joined_at' => '2025-01-15',
            'email_verified_at' => $now,
        ]);

        $siti = User::query()->create([
            'name' => 'Siti Rahayu',
            'email' => 'siti.rahayu@gmail.com',
            'phone' => '08234567890',
            'password' => Hash::make('password123'),
            'role' => UserRole::Customer,
            'joined_at' => '2025-02-20',
            'email_verified_at' => $now,
        ]);

        $ahmad = User::query()->create([
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad.fauzi@gmail.com',
            'phone' => '08345678901',
            'password' => Hash::make('password123'),
            'role' => UserRole::Customer,
            'joined_at' => '2025-03-10',
            'email_verified_at' => $now,
        ]);

        $diana = User::query()->create([
            'name' => 'Diana Putri',
            'email' => 'diana.putri@gmail.com',
            'phone' => '08456789012',
            'password' => Hash::make('password123'),
            'role' => UserRole::Customer,
            'joined_at' => '2024-12-01',
            'email_verified_at' => $now,
        ]);

        $rizky = User::query()->create([
            'name' => 'Rizky Pratama',
            'email' => 'rizky.pratama@gmail.com',
            'phone' => '08567890123',
            'password' => Hash::make('password123'),
            'role' => UserRole::Customer,
            'joined_at' => '2025-05-05',
            'email_verified_at' => $now,
        ]);

        $lina = User::query()->create([
            'name' => 'Lina Susanti',
            'email' => 'lina.susanti@gmail.com',
            'phone' => '08678901234',
            'password' => Hash::make('password123'),
            'role' => UserRole::Customer,
            'joined_at' => '2025-01-30',
            'email_verified_at' => $now,
        ]);

        // 3. Bookings (current + recent + historical for analytics)
        $dToday = $now->format('Y-m-d');
        $dTomorrow = $now->copy()->addDay()->format('Y-m-d');
        $dPlus2 = $now->copy()->addDays(2)->format('Y-m-d');
        $dPlus3 = $now->copy()->addDays(3)->format('Y-m-d');
        $dMinus1 = $now->copy()->subDay()->format('Y-m-d');
        $dMinus2 = $now->copy()->subDays(2)->format('Y-m-d');
        $dMinus4 = $now->copy()->subDays(4)->format('Y-m-d');

        $codePrefix = fn (string $date, string $seq): string => 'LB-'.str_replace('-', '', $date).'-'.$seq;
        $twoHoursPrice = 2 * Court::PRICE_PER_HOUR;
        $threeHoursPrice = 3 * Court::PRICE_PER_HOUR;

        $seedBookings = [
            [
                'code' => $codePrefix($dTomorrow, '001'),
                'user' => $andi,
                'court' => $courtA,
                'date' => $dTomorrow,
                'start_hour' => 19,
                'end_hour' => 21,
                'total_price' => $twoHoursPrice,
                'paid_amount' => $twoHoursPrice,
                'remaining_amount' => 0,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::Lunas,
                'status' => BookingStatus::Dikonfirmasi,
                'booking_source' => BookingSource::Online,
                'channel' => 'qris',
                'provider' => 'midtrans',
                'order_id' => 'GOR-'.str_replace('-', '', $dTomorrow).'-SD01',
                'paid_at' => $now->copy()->subHours(4),
                'admin_notes' => null,
                'verified_by' => $admin->id,
                'verified_at' => $now->copy()->subHours(4),
            ],
            [
                'code' => $codePrefix($dToday, '002'),
                'user' => $andi,
                'court' => $courtB,
                'date' => $dToday,
                'start_hour' => 20,
                'end_hour' => 22,
                'total_price' => $twoHoursPrice,
                'paid_amount' => $twoHoursPrice,
                'remaining_amount' => 0,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::Lunas,
                'status' => BookingStatus::Dikonfirmasi,
                'booking_source' => BookingSource::Online,
                'channel' => 'qris',
                'provider' => 'midtrans',
                'order_id' => 'GOR-'.str_replace('-', '', $dToday).'-SD02',
                'paid_at' => $now->copy()->subHours(3),
                'admin_notes' => null,
            ],
            [
                'code' => $codePrefix($dPlus2, '003'),
                'user' => $andi,
                'court' => $courtA,
                'date' => $dPlus2,
                'start_hour' => 16,
                'end_hour' => 18,
                'total_price' => $twoHoursPrice,
                'paid_amount' => 0,
                'remaining_amount' => $twoHoursPrice,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::BelumBayar,
                'status' => BookingStatus::MenungguPembayaran,
                'booking_source' => BookingSource::Online,
                'channel' => 'qris',
                'provider' => 'midtrans',
                'order_id' => 'GOR-'.str_replace('-', '', $dPlus2).'-SD03',
                'expires_at' => $now->copy()->addMinutes(15),
                'admin_notes' => null,
            ],
            [
                'code' => $codePrefix($dMinus1, '004'),
                'user' => $andi,
                'court' => $courtC,
                'date' => $dMinus1,
                'start_hour' => 18,
                'end_hour' => 20,
                'total_price' => $twoHoursPrice,
                'paid_amount' => $twoHoursPrice,
                'remaining_amount' => 0,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::Lunas,
                'status' => BookingStatus::Selesai,
                'booking_source' => BookingSource::Online,
                'channel' => 'qris',
                'provider' => 'midtrans',
                'order_id' => 'GOR-'.str_replace('-', '', $dMinus1).'-SD04',
                'paid_at' => $now->copy()->subDay(),
                'admin_notes' => null,
                'verified_by' => $admin->id,
                'verified_at' => $now->copy()->subDay(),
            ],
            [
                'code' => $codePrefix($dMinus4, '005'),
                'user' => $andi,
                'court' => $courtA,
                'date' => $dMinus4,
                'start_hour' => 8,
                'end_hour' => 10,
                'total_price' => $twoHoursPrice,
                'paid_amount' => 0,
                'remaining_amount' => $twoHoursPrice,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::BelumBayar,
                'status' => BookingStatus::Dibatalkan,
                'booking_source' => BookingSource::Online,
                'admin_notes' => 'Dibatalkan oleh pelanggan sebelum melakukan pembayaran.',
            ],
            [
                'code' => $codePrefix($dToday, '006'),
                'user' => $budi,
                'court' => $courtA,
                'date' => $dToday,
                'start_hour' => 8,
                'end_hour' => 10,
                'total_price' => $twoHoursPrice,
                'paid_amount' => $twoHoursPrice,
                'remaining_amount' => 0,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::Lunas,
                'status' => BookingStatus::Dikonfirmasi,
                'booking_source' => BookingSource::Online,
                'channel' => 'qris',
                'provider' => 'midtrans',
                'order_id' => 'GOR-'.str_replace('-', '', $dToday).'-SD06',
                'paid_at' => $now->copy()->subHours(12),
                'admin_notes' => null,
                'verified_by' => $admin->id,
                'verified_at' => $now->copy()->subHours(12),
            ],
            [
                'code' => $codePrefix($dToday, '007'),
                'user' => $ahmad,
                'court' => $courtA,
                'date' => $dToday,
                'start_hour' => 17,
                'end_hour' => 19,
                'total_price' => $twoHoursPrice,
                'paid_amount' => $twoHoursPrice,
                'remaining_amount' => 0,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::Lunas,
                'status' => BookingStatus::Dikonfirmasi,
                'booking_source' => BookingSource::Offline,
                'channel' => 'cash',
                'provider' => 'manual',
                'paid_at' => $now->copy()->subHours(4),
                'admin_notes' => 'Booking offline via WhatsApp / Kasir GOR.',
                'verified_by' => $admin->id,
                'verified_at' => $now->copy()->subHours(4),
            ],
            [
                'code' => $codePrefix($dToday, '008'),
                'user' => $diana,
                'court' => $courtC,
                'date' => $dToday,
                'start_hour' => 19,
                'end_hour' => 22,
                'total_price' => $threeHoursPrice,
                'paid_amount' => 0,
                'remaining_amount' => $threeHoursPrice,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::BelumBayar,
                'status' => BookingStatus::MenungguVerifikasi,
                'booking_source' => BookingSource::Online,
                'channel' => 'qris',
                'provider' => 'manual',
                'admin_notes' => null,
            ],
            [
                'code' => $codePrefix($dToday, '009'),
                'user' => $rizky,
                'court' => $courtA,
                'date' => $dToday,
                'start_hour' => 13,
                'end_hour' => 15,
                'total_price' => $twoHoursPrice,
                'paid_amount' => 0,
                'remaining_amount' => $twoHoursPrice,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::BelumBayar,
                'status' => BookingStatus::MenungguPembayaran,
                'booking_source' => BookingSource::Online,
                'channel' => 'qris',
                'provider' => 'midtrans',
                'order_id' => 'GOR-'.str_replace('-', '', $dToday).'-SD09',
                'expires_at' => $now->copy()->addMinutes(15),
                'admin_notes' => null,
            ],
            [
                'code' => $codePrefix($dMinus2, '010'),
                'user' => $siti,
                'court' => $courtB,
                'date' => $dMinus2,
                'start_hour' => 17,
                'end_hour' => 19,
                'total_price' => $twoHoursPrice,
                'paid_amount' => $twoHoursPrice,
                'remaining_amount' => 0,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::Lunas,
                'status' => BookingStatus::Selesai,
                'booking_source' => BookingSource::Online,
                'channel' => 'qris',
                'provider' => 'midtrans',
                'order_id' => 'GOR-'.str_replace('-', '', $dMinus2).'-SD10',
                'paid_at' => $now->copy()->subDays(2),
                'admin_notes' => null,
                'verified_by' => $admin->id,
                'verified_at' => $now->copy()->subDays(2),
            ],
            [
                'code' => $codePrefix($dPlus3, '011'),
                'user' => $lina,
                'court' => $courtB,
                'date' => $dPlus3,
                'start_hour' => 9,
                'end_hour' => 11,
                'total_price' => $twoHoursPrice,
                'paid_amount' => $twoHoursPrice,
                'remaining_amount' => 0,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::Lunas,
                'status' => BookingStatus::Dikonfirmasi,
                'booking_source' => BookingSource::Offline,
                'channel' => 'cash',
                'provider' => 'manual',
                'paid_at' => $now->copy()->subHours(6),
                'admin_notes' => 'Member rutin pagi.',
                'verified_by' => $admin->id,
                'verified_at' => $now->copy()->subHours(6),
            ],
        ];

        // Additional historical completed bookings across previous days and months for rich analytics
        $historicalConfigs = [
            ['offsetDays' => 3, 'user' => $budi, 'court' => $courtA, 'start' => 18, 'end' => 21],
            ['offsetDays' => 3, 'user' => $diana, 'court' => $courtB, 'start' => 19, 'end' => 22],
            ['offsetDays' => 5, 'user' => $lina, 'court' => $courtC, 'start' => 8, 'end' => 10],
            ['offsetDays' => 6, 'user' => $siti, 'court' => $courtA, 'start' => 16, 'end' => 19],
            ['offsetDays' => 10, 'user' => $ahmad, 'court' => $courtB, 'start' => 18, 'end' => 21],
            ['offsetDays' => 14, 'user' => $diana, 'court' => $courtC, 'start' => 19, 'end' => 22],
            ['offsetDays' => 35, 'user' => $budi, 'court' => $courtA, 'start' => 17, 'end' => 20],
            ['offsetDays' => 45, 'user' => $lina, 'court' => $courtB, 'start' => 8, 'end' => 11],
            ['offsetDays' => 68, 'user' => $siti, 'court' => $courtC, 'start' => 18, 'end' => 21],
            ['offsetDays' => 95, 'user' => $diana, 'court' => $courtA, 'start' => 19, 'end' => 22],
            ['offsetDays' => 125, 'user' => $ahmad, 'court' => $courtB, 'start' => 17, 'end' => 20],
            ['offsetDays' => 155, 'user' => $budi, 'court' => $courtC, 'start' => 18, 'end' => 21],
        ];

        $seq = 12;
        foreach ($historicalConfigs as $cfg) {
            $dStr = $now->copy()->subDays($cfg['offsetDays'])->format('Y-m-d');
            $total = ($cfg['end'] - $cfg['start']) * Court::PRICE_PER_HOUR;
            $seqStr = str_pad((string) $seq++, 3, '0', STR_PAD_LEFT);
            $paidAt = $now->copy()->subDays($cfg['offsetDays']);

            $seedBookings[] = [
                'code' => $codePrefix($dStr, $seqStr),
                'user' => $cfg['user'],
                'court' => $cfg['court'],
                'date' => $dStr,
                'start_hour' => $cfg['start'],
                'end_hour' => $cfg['end'],
                'total_price' => $total,
                'paid_amount' => $total,
                'remaining_amount' => 0,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::Lunas,
                'status' => BookingStatus::Selesai,
                'booking_source' => BookingSource::Online,
                'channel' => 'qris',
                'provider' => 'midtrans',
                'order_id' => 'GOR-'.str_replace('-', '', $dStr).'-S'.$seqStr,
                'paid_at' => $paidAt,
                'admin_notes' => null,
                'verified_by' => $admin->id,
                'verified_at' => $paidAt,
            ];
        }

        foreach ($seedBookings as $b) {
            $booking = Booking::query()->create([
                'code' => $b['code'],
                'order_id' => $b['order_id'] ?? null,
                'user_id' => $b['user']->id,
                'customer_name' => $b['user']->name,
                'customer_email' => $b['user']->email,
                'customer_phone' => $b['user']->phone ?? '-',
                'court_id' => $b['court']->id,
                'court_name' => $b['court']->name,
                'date' => $b['date'],
                'start_hour' => $b['start_hour'],
                'end_hour' => $b['end_hour'],
                'total_price' => $b['total_price'],
                'paid_amount' => $b['paid_amount'],
                'remaining_amount' => $b['remaining_amount'],
                'payment_scheme' => $b['payment_scheme'],
                'payment_status' => $b['payment_status'],
                'status' => $b['status'],
                'payment_type' => $b['payment_status'] === PaymentStatus::Lunas ? ($b['channel'] ?? null) : null,
                'paid_at' => $b['paid_at'] ?? null,
                'expires_at' => $b['expires_at'] ?? null,
                'booking_source' => $b['booking_source'],
                'admin_notes' => $b['admin_notes'],
                'verified_by' => $b['verified_by'] ?? null,
                'verified_at' => $b['verified_at'] ?? null,
            ]);

            if ($b['status'] === BookingStatus::Dibatalkan) {
                continue;
            }

            $txStatus = match ($b['status']) {
                BookingStatus::MenungguPembayaran => 'pending',
                BookingStatus::MenungguVerifikasi => 'waiting_verification',
                default => 'paid',
            };

            PaymentTransaction::query()->create([
                'booking_id' => $booking->id,
                'channel' => $b['channel'] ?? 'qris',
                'purpose' => 'full',
                'amount' => $b['total_price'],
                'status' => $txStatus,
                'provider' => $b['provider'] ?? 'midtrans',
                'provider_order_id' => $b['order_id'] ?? null,
                'expires_at' => $b['expires_at'] ?? null,
                'paid_at' => $txStatus === 'paid' ? ($b['paid_at'] ?? $now) : null,
                'verified_by' => $txStatus === 'paid'
                    ? ($b['verified_by'] ?? (($b['provider'] ?? null) === 'manual' ? $admin->id : null))
                    : null,
                'verified_at' => $txStatus === 'paid'
                    ? ($b['verified_at'] ?? (($b['provider'] ?? null) === 'manual' ? $now : null))
                    : null,
                'notes' => 'Data seed transaksi pembayaran.',
            ]);
        }

        // 4. Initial Backup Logs
        BackupLog::query()->create([
            'filename' => 'lebah_badminton_backup_'.$now->copy()->subDays(1)->format('Y-m-d_His').'.json',
            'format' => 'JSON',
            'file_path' => null,
            'size_bytes' => 151552,
            'size_label' => '148 KB',
            'tables' => 'Pelanggan, Lapangan, Booking, Pembayaran',
            'created_by' => $hendra->id,
            'created_by_name' => 'H. Hendra Wijaya (Admin)',
            'status' => 'Berhasil',
            'created_at' => $now->copy()->subDays(1),
            'updated_at' => $now->copy()->subDays(1),
        ]);

        BackupLog::query()->create([
            'filename' => 'lebah_badminton_backup_'.$now->copy()->subDays(7)->format('Y-m-d_091500').'.sql',
            'format' => 'SQL',
            'file_path' => null,
            'size_bytes' => 319488,
            'size_label' => '312 KB',
            'tables' => 'Pelanggan, Lapangan, Booking, Pembayaran',
            'created_by' => $admin->id,
            'created_by_name' => 'Admin Lebah Badminton',
            'status' => 'Berhasil',
            'created_at' => $now->copy()->subDays(7),
            'updated_at' => $now->copy()->subDays(7),
        ]);
    }
}
