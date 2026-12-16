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

        $courtMerah = Court::query()->firstOrCreate(
            ['name' => 'Lapangan Merah'],
            [
                'price_per_hour' => Court::PRICE_PER_HOUR,
                'description' => 'Karpet vinyl merah berdaya cengkeram tinggi dengan jarak antar lapangan yang nyaman.',
                'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.37.jpeg',
                'is_active' => true,
            ],
        );

        $courtHijau = Court::query()->firstOrCreate(
            ['name' => 'Lapangan Hijau'],
            [
                'price_per_hour' => Court::PRICE_PER_HOUR,
                'description' => 'Karpet vinyl hijau di posisi tengah arena dengan sirkulasi udara lega dan net kompetisi.',
                'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.40.jpeg',
                'is_active' => true,
            ],
        );

        $courtBiru = Court::query()->firstOrCreate(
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

        $additionalCustomerAccounts = [
            ['Dewi Anggraini', 'dewi.anggraini@gmail.com', '08770000001', '2024-11-12'],
            ['Fajar Nugroho', 'fajar.nugroho@gmail.com', '08770000002', '2025-04-18'],
            ['Nanda Puspita', 'nanda.puspita@gmail.com', '08770000003', '2025-06-03'],
            ['Dimas Saputra', 'dimas.saputra@gmail.com', '08770000004', '2025-07-21'],
            ['Rani Oktaviani', 'rani.oktaviani@gmail.com', '08770000005', '2025-08-09'],
            ['Arif Setiawan', 'arif.setiawan@gmail.com', '08770000006', '2025-09-14'],
            ['Putri Maharani', 'putri.maharani@gmail.com', '08770000007', '2025-10-02'],
            ['Eko Prasetyo', 'eko.prasetyo@gmail.com', '08770000008', '2025-10-27'],
            ['Wulan Kartika', 'wulan.kartika@gmail.com', '08770000009', '2025-11-05'],
            ['Yusuf Ramadhan', 'yusuf.ramadhan@gmail.com', '08770000010', '2025-11-22'],
        ];

        $additionalCustomers = [];
        foreach ($additionalCustomerAccounts as [$name, $email, $phone, $joinedAt]) {
            $additionalCustomers[] = User::query()->create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => Hash::make('password123'),
                'role' => UserRole::Customer,
                'joined_at' => $joinedAt,
                'email_verified_at' => $now,
            ]);
        }

        $customers = array_merge(
            [$andi, $budi, $siti, $ahmad, $diana, $rizky, $lina],
            $additionalCustomers,
        );
        $courts = [$courtMerah, $courtHijau, $courtBiru];
        $today = $now->copy()->startOfDay();
        $pendingSlotIndexes = [
            0 => [0, 1],
            1 => [0],
            2 => [0],
            3 => [0],
        ];
        $cancelledOffsets = [-2, -6, -10, -15, -20];
        $expiredOffsets = [-2, -10];
        $offlineNotes = ['Booking rutin mingguan', 'Main bareng kantor', 'Walk-in'];
        $sequence = 1;

        for ($dayOffset = -21; $dayOffset <= 5; $dayOffset++) {
            $date = $today->copy()->addDays($dayOffset);
            $isToday = $dayOffset === 0;
            $isWeekend = $date->isWeekend();
            $isBusyWeekday = in_array($date->dayOfWeekIso, [1, 3, 5], true);
            $dailyBookingCount = $isToday || $isWeekend ? 3 : ($isBusyWeekday ? 2 : 1);

            if ($isToday) {
                $slots = [
                    ['start' => 16, 'duration' => 2],
                    ['start' => 18, 'duration' => 1],
                    ['start' => 20, 'duration' => 2],
                ];
            } elseif ($isWeekend) {
                $slots = [
                    ['start' => 9, 'duration' => 2],
                    ['start' => 15, 'duration' => 3],
                    ['start' => 18, 'duration' => 2],
                ];
            } elseif ($dailyBookingCount === 2) {
                $slots = [
                    ['start' => 16, 'duration' => 2],
                    ['start' => 19, 'duration' => 3],
                ];
            } else {
                $weekdayStartHours = [17, 18, 19];
                $weekdayDurations = [1, 2, 3];
                $slotIndex = abs($dayOffset) % count($weekdayStartHours);

                $slots = [[
                    'start' => $weekdayStartHours[$slotIndex],
                    'duration' => $weekdayDurations[$slotIndex],
                ]];
            }

            foreach (array_slice($slots, 0, $dailyBookingCount) as $slotIndex => $slot) {
                $isCancelled = $slotIndex === 0 && in_array($dayOffset, $cancelledOffsets, true);
                $isExpired = $isCancelled && in_array($dayOffset, $expiredOffsets, true);
                $isPending = in_array($slotIndex, $pendingSlotIndexes[$dayOffset] ?? [], true);
                $bookingStatus = match (true) {
                    $isCancelled => BookingStatus::Dibatalkan,
                    $isPending => BookingStatus::MenungguPembayaran,
                    $dayOffset < 0 => BookingStatus::Selesai,
                    default => BookingStatus::Dikonfirmasi,
                };
                $bookingSource = $isPending || $isExpired || $sequence % 4 !== 0
                    ? BookingSource::Online
                    : BookingSource::Offline;
                $paymentStatus = in_array($bookingStatus, [BookingStatus::Selesai, BookingStatus::Dikonfirmasi], true)
                    ? PaymentStatus::Lunas
                    : PaymentStatus::BelumBayar;
                $startHour = $slot['start'];
                $endHour = $startHour + $slot['duration'];
                $totalPrice = $slot['duration'] * Court::PRICE_PER_HOUR;
                $expiresAt = match (true) {
                    $isPending => $now->copy()->addMinutes(15),
                    $isExpired => $date->copy()->subDay()->setTime(12, 0),
                    default => null,
                };
                $orderId = $bookingSource === BookingSource::Online
                    ? 'GOR-'.$date->format('Ymd').'-SD'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT)
                    : null;
                $paidAt = $paymentStatus === PaymentStatus::Lunas
                    ? $now->copy()->subDays(max(0, -$dayOffset))->subMinutes(30)
                    : null;
                $adminNotes = match (true) {
                    $isExpired => 'Masa pembayaran habis; booking dilepas otomatis.',
                    $isCancelled => 'Dibatalkan pelanggan sebelum jadwal bermain.',
                    $bookingSource === BookingSource::Offline => $offlineNotes[($sequence - 1) % count($offlineNotes)],
                    default => null,
                };
                $court = $courts[$slotIndex];
                $customer = $customers[($sequence - 1) % count($customers)];

                $booking = Booking::query()->create([
                    'code' => 'LB-'.$date->format('Ymd').'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                    'order_id' => $orderId,
                    'user_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'customer_email' => $customer->email,
                    'customer_phone' => $customer->phone ?? '-',
                    'court_id' => $court->id,
                    'court_name' => $court->name,
                    'date' => $date->format('Y-m-d'),
                    'start_hour' => $startHour,
                    'end_hour' => $endHour,
                    'total_price' => $totalPrice,
                    'paid_amount' => $paymentStatus === PaymentStatus::Lunas ? $totalPrice : 0,
                    'remaining_amount' => $paymentStatus === PaymentStatus::Lunas ? 0 : $totalPrice,
                    'payment_scheme' => PaymentScheme::Lunas,
                    'payment_status' => $paymentStatus,
                    'status' => $bookingStatus,
                    'payment_type' => $paymentStatus === PaymentStatus::Lunas
                        ? ($bookingSource === BookingSource::Online ? 'qris' : 'cash')
                        : null,
                    'paid_at' => $paidAt,
                    'expires_at' => $expiresAt,
                    'booking_source' => $bookingSource,
                    'admin_notes' => $adminNotes,
                    'verified_by' => $bookingSource === BookingSource::Offline && $paymentStatus === PaymentStatus::Lunas
                        ? $admin->id
                        : null,
                    'verified_at' => $bookingSource === BookingSource::Offline && $paymentStatus === PaymentStatus::Lunas
                        ? $paidAt
                        : null,
                ]);

                $transactionStatus = match (true) {
                    $isPending => 'pending',
                    $isExpired => 'expired',
                    $isCancelled => 'cancelled',
                    $bookingSource === BookingSource::Offline => 'paid',
                    default => 'settlement',
                };
                $transactionIsPaid = in_array($transactionStatus, ['paid', 'settlement'], true);

                PaymentTransaction::query()->create([
                    'booking_id' => $booking->id,
                    'channel' => $bookingSource === BookingSource::Online ? 'qris' : 'cash',
                    'purpose' => 'full',
                    'amount' => $totalPrice,
                    'status' => $transactionStatus,
                    'provider' => $bookingSource === BookingSource::Online ? 'midtrans' : 'manual',
                    'provider_order_id' => $orderId,
                    'expires_at' => $expiresAt,
                    'paid_at' => $transactionIsPaid ? $paidAt : null,
                    'verified_by' => $transactionStatus === 'paid' ? $admin->id : null,
                    'verified_at' => $transactionStatus === 'paid' ? $paidAt : null,
                    'notes' => match (true) {
                        $isPending => 'Menunggu pembayaran QRIS.',
                        $isExpired => 'Pembayaran QRIS kedaluwarsa.',
                        $isCancelled => 'Booking dibatalkan sebelum dibayar.',
                        $bookingSource === BookingSource::Offline => 'Pembayaran tunai di kasir GOR.',
                        default => 'Pembayaran QRIS Midtrans berhasil.',
                    },
                ]);

                $sequence++;
            }
        }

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
