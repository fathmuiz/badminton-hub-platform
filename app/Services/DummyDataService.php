<?php

namespace App\Services;

use Carbon\Carbon;

class DummyDataService
{
    public const SESSION_KEY = 'lebah_dummy_state_v1';

    public static function gorInfo(): array
    {
        return [
            'name' => 'Hall GOR Badminton Lebah',
            'short_name' => 'Lebah Badminton',
            'address' => 'Jl. Raden Fatah Gg. Masjid II, RT.001/RW.011, Sudimara Selatan, Ciledug, Kota Tangerang, Banten 15151',
            'short_address' => 'Sudimara Selatan, Ciledug, Kota Tangerang',
            'phone' => '+62 812 3456 7890',
            'email' => 'halo@lebahbadminton.id',
            'hours' => '07:00 – 22:00 WIB',
        ];
    }

    public static function bankInfo(): array
    {
        return [
            'bankName' => 'Bank BCA',
            'accountNumber' => '1234567890',
            'accountName' => 'LEBAH BADMINTON',
            'branchName' => 'Cabang Ciledug, Tangerang',
        ];
    }

    public static function timeSlots(): array
    {
        return range(7, 22);
    }

    public static function defaultCourts(): array
    {
        return [
            [
                'id' => 'court-1',
                'name' => 'Lapangan A',
                'pricePerHour' => 80000,
                'description' => 'Karpet vinyl biru standar kompetisi dengan pencahayaan LED merata dan garis presisi.',
                'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.39.jpeg',
                'isActive' => true,
            ],
            [
                'id' => 'court-2',
                'name' => 'Lapangan B',
                'pricePerHour' => 80000,
                'description' => 'Karpet vinyl hijau di posisi tengah arena dengan sirkulasi udara lega dan net kompetisi.',
                'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.40.jpeg',
                'isActive' => true,
            ],
            [
                'id' => 'court-3',
                'name' => 'Lapangan C',
                'pricePerHour' => 80000,
                'description' => 'Karpet vinyl merah berdaya cengkeram tinggi dengan jarak antar lapangan yang nyaman.',
                'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.37.jpeg',
                'isActive' => true,
            ],
        ];
    }

    public static function defaultUsers(): array
    {
        return [
            [
                'id' => 'current-user',
                'name' => 'Andi Pratama',
                'email' => 'pelanggan@lebahbadminton.id',
                'phone' => '08111222333',
                'password' => 'password',
                'bookingCount' => 4,
                'joinedAt' => '2025-03-01',
                'role' => 'customer',
            ],
            [
                'id' => 'admin-1',
                'name' => 'Admin Lebah Badminton',
                'email' => 'admin@lebahbadminton.id',
                'phone' => '081234567890',
                'password' => 'admin123',
                'bookingCount' => 0,
                'joinedAt' => '2024-01-01',
                'role' => 'admin',
            ],
            [
                'id' => 'owner-1',
                'name' => 'H. Hendra Wijaya',
                'email' => 'owner@lebahbadminton.id',
                'phone' => '081298765432',
                'password' => 'owner123',
                'bookingCount' => 0,
                'joinedAt' => '2023-06-01',
                'role' => 'owner',
            ],
            [
                'id' => 'user-1',
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'phone' => '08123456789',
                'password' => 'pass',
                'bookingCount' => 12,
                'joinedAt' => '2025-01-15',
                'role' => 'customer',
            ],
            [
                'id' => 'user-2',
                'name' => 'Siti Rahayu',
                'email' => 'siti@example.com',
                'phone' => '08234567890',
                'password' => 'pass',
                'bookingCount' => 8,
                'joinedAt' => '2025-02-20',
                'role' => 'customer',
            ],
            [
                'id' => 'user-3',
                'name' => 'Ahmad Fauzi',
                'email' => 'ahmad@example.com',
                'phone' => '08345678901',
                'password' => 'pass',
                'bookingCount' => 5,
                'joinedAt' => '2025-03-10',
                'role' => 'customer',
            ],
            [
                'id' => 'user-4',
                'name' => 'Diana Putri',
                'email' => 'diana@example.com',
                'phone' => '08456789012',
                'password' => 'pass',
                'bookingCount' => 20,
                'joinedAt' => '2024-12-01',
                'role' => 'customer',
            ],
            [
                'id' => 'user-5',
                'name' => 'Rizky Pratama',
                'email' => 'rizky@example.com',
                'phone' => '08567890123',
                'password' => 'pass',
                'bookingCount' => 3,
                'joinedAt' => '2025-05-05',
                'role' => 'customer',
            ],
            [
                'id' => 'user-6',
                'name' => 'Lina Susanti',
                'email' => 'lina@example.com',
                'phone' => '08678901234',
                'password' => 'pass',
                'bookingCount' => 15,
                'joinedAt' => '2025-01-30',
                'role' => 'customer',
            ],
        ];
    }

    public static function defaultBookings(): array
    {
        $today = Carbon::now('Asia/Jakarta');
        $dToday = $today->format('Y-m-d');
        $dTomorrow = $today->copy()->addDay()->format('Y-m-d');
        $dPlus2 = $today->copy()->addDays(2)->format('Y-m-d');
        $dPlus3 = $today->copy()->addDays(3)->format('Y-m-d');
        $dMinus1 = $today->copy()->subDay()->format('Y-m-d');
        $dMinus2 = $today->copy()->subDays(2)->format('Y-m-d');
        $dMinus4 = $today->copy()->subDays(4)->format('Y-m-d');

        $codePrefix = fn(string $date, string $seq) => 'LB-' . str_replace('-', '', $date) . '-' . $seq;

        return [
            [
                'id' => 'bkg-001',
                'code' => $codePrefix($dTomorrow, '001'),
                'customerId' => 'current-user',
                'customerName' => 'Andi Pratama',
                'customerEmail' => 'pelanggan@lebahbadminton.id',
                'customerPhone' => '08111222333',
                'courtId' => 'court-1',
                'courtName' => 'Lapangan A',
                'date' => $dTomorrow,
                'startHour' => 19,
                'endHour' => 21,
                'totalPrice' => 160000,
                'paidAmount' => 80000,
                'remainingAmount' => 80000,
                'paymentScheme' => 'dp',
                'paymentStatus' => 'dp',
                'status' => 'dikonfirmasi',
                'bookingSource' => 'online',
                'paymentProof' => '/images/WhatsApp_Image_2026-12-03_at_16.44.52.jpeg',
                'paymentProofLabel' => 'Transfer BCA DP 50% — Rp 80.000',
                'createdAt' => $today->copy()->subHours(5)->toIso8601String(),
                'adminNotes' => 'DP 50% terverifikasi. Pelunasan Rp 80.000 dilakukan di kasir GOR sebelum bermain.',
            ],
            [
                'id' => 'bkg-002',
                'code' => $codePrefix($dToday, '002'),
                'customerId' => 'current-user',
                'customerName' => 'Andi Pratama',
                'customerEmail' => 'pelanggan@lebahbadminton.id',
                'customerPhone' => '08111222333',
                'courtId' => 'court-2',
                'courtName' => 'Lapangan B',
                'date' => $dToday,
                'startHour' => 20,
                'endHour' => 22,
                'totalPrice' => 160000,
                'paidAmount' => 160000,
                'remainingAmount' => 0,
                'paymentScheme' => 'lunas',
                'paymentStatus' => 'lunas',
                'status' => 'menunggu_verifikasi',
                'bookingSource' => 'online',
                'paymentProof' => '/images/WhatsApp_Image_2026-12-03_at_16.44.40.jpeg',
                'paymentProofLabel' => 'Bukti Transfer BCA Lunas — Rp 160.000',
                'createdAt' => $today->copy()->subHours(2)->toIso8601String(),
                'adminNotes' => null,
            ],
            [
                'id' => 'bkg-003',
                'code' => $codePrefix($dPlus2, '003'),
                'customerId' => 'current-user',
                'customerName' => 'Andi Pratama',
                'customerEmail' => 'pelanggan@lebahbadminton.id',
                'customerPhone' => '08111222333',
                'courtId' => 'court-1',
                'courtName' => 'Lapangan A',
                'date' => $dPlus2,
                'startHour' => 16,
                'endHour' => 18,
                'totalPrice' => 160000,
                'paidAmount' => 0,
                'remainingAmount' => 160000,
                'paymentScheme' => 'lunas',
                'paymentStatus' => 'belum_bayar',
                'status' => 'menunggu_pembayaran',
                'bookingSource' => 'online',
                'paymentProof' => null,
                'paymentProofLabel' => null,
                'createdAt' => $today->copy()->subHour()->toIso8601String(),
                'adminNotes' => null,
            ],
            [
                'id' => 'bkg-004',
                'code' => $codePrefix($dMinus1, '004'),
                'customerId' => 'current-user',
                'customerName' => 'Andi Pratama',
                'customerEmail' => 'pelanggan@lebahbadminton.id',
                'customerPhone' => '08111222333',
                'courtId' => 'court-3',
                'courtName' => 'Lapangan C',
                'date' => $dMinus1,
                'startHour' => 18,
                'endHour' => 20,
                'totalPrice' => 160000,
                'paidAmount' => 160000,
                'remainingAmount' => 0,
                'paymentScheme' => 'lunas',
                'paymentStatus' => 'lunas',
                'status' => 'selesai',
                'bookingSource' => 'online',
                'paymentProof' => '/images/WhatsApp_Image_2026-12-03_at_16.44.37.jpeg',
                'paymentProofLabel' => 'Transfer BCA Lunas — Rp 160.000',
                'createdAt' => $today->copy()->subDays(2)->toIso8601String(),
                'adminNotes' => null,
            ],
            [
                'id' => 'bkg-005',
                'code' => $codePrefix($dMinus4, '005'),
                'customerId' => 'current-user',
                'customerName' => 'Andi Pratama',
                'customerEmail' => 'pelanggan@lebahbadminton.id',
                'customerPhone' => '08111222333',
                'courtId' => 'court-1',
                'courtName' => 'Lapangan A',
                'date' => $dMinus4,
                'startHour' => 8,
                'endHour' => 10,
                'totalPrice' => 160000,
                'paidAmount' => 0,
                'remainingAmount' => 160000,
                'paymentScheme' => 'lunas',
                'paymentStatus' => 'belum_bayar',
                'status' => 'dibatalkan',
                'bookingSource' => 'online',
                'paymentProof' => null,
                'paymentProofLabel' => null,
                'createdAt' => $today->copy()->subDays(5)->toIso8601String(),
                'adminNotes' => 'Dibatalkan oleh pelanggan sebelum melakukan transfer.',
            ],
            [
                'id' => 'bkg-006',
                'code' => $codePrefix($dToday, '006'),
                'customerId' => 'user-1',
                'customerName' => 'Budi Santoso',
                'customerEmail' => 'budi@example.com',
                'customerPhone' => '08123456789',
                'courtId' => 'court-1',
                'courtName' => 'Lapangan A',
                'date' => $dToday,
                'startHour' => 8,
                'endHour' => 10,
                'totalPrice' => 160000,
                'paidAmount' => 160000,
                'remainingAmount' => 0,
                'paymentScheme' => 'lunas',
                'paymentStatus' => 'lunas',
                'status' => 'dikonfirmasi',
                'bookingSource' => 'online',
                'paymentProof' => '/images/WhatsApp_Image_2026-12-03_at_16.44.39.jpeg',
                'paymentProofLabel' => 'Transfer BCA Lunas — Rp 160.000',
                'createdAt' => $today->copy()->subDay()->toIso8601String(),
                'adminNotes' => null,
            ],
            [
                'id' => 'bkg-007',
                'code' => $codePrefix($dToday, '007'),
                'customerId' => 'user-3',
                'customerName' => 'Ahmad Fauzi',
                'customerEmail' => 'ahmad@example.com',
                'customerPhone' => '08345678901',
                'courtId' => 'court-1',
                'courtName' => 'Lapangan A',
                'date' => $dToday,
                'startHour' => 17,
                'endHour' => 19,
                'totalPrice' => 160000,
                'paidAmount' => 80000,
                'remainingAmount' => 80000,
                'paymentScheme' => 'dp',
                'paymentStatus' => 'dp',
                'status' => 'dikonfirmasi',
                'bookingSource' => 'offline',
                'paymentProof' => null,
                'paymentProofLabel' => 'Tunai Kasir (DP 50%) — Rp 80.000',
                'createdAt' => $today->copy()->subHours(4)->toIso8601String(),
                'adminNotes' => 'Booking offline via WhatsApp / Kasir GOR.',
            ],
            [
                'id' => 'bkg-008',
                'code' => $codePrefix($dToday, '008'),
                'customerId' => 'user-4',
                'customerName' => 'Diana Putri',
                'customerEmail' => 'diana@example.com',
                'customerPhone' => '08456789012',
                'courtId' => 'court-3',
                'courtName' => 'Lapangan C',
                'date' => $dToday,
                'startHour' => 19,
                'endHour' => 22,
                'totalPrice' => 240000,
                'paidAmount' => 120000,
                'remainingAmount' => 120000,
                'paymentScheme' => 'dp',
                'paymentStatus' => 'dp',
                'status' => 'menunggu_verifikasi',
                'bookingSource' => 'online',
                'paymentProof' => '/images/WhatsApp_Image_2026-12-03_at_16.44.40.jpeg',
                'paymentProofLabel' => 'Transfer BCA DP 50% — Rp 120.000',
                'createdAt' => $today->copy()->subMinutes(45)->toIso8601String(),
                'adminNotes' => null,
            ],
            [
                'id' => 'bkg-009',
                'code' => $codePrefix($dToday, '009'),
                'customerId' => 'user-5',
                'customerName' => 'Rizky Pratama',
                'customerEmail' => 'rizky@example.com',
                'customerPhone' => '08567890123',
                'courtId' => 'court-1',
                'courtName' => 'Lapangan A',
                'date' => $dToday,
                'startHour' => 13,
                'endHour' => 15,
                'totalPrice' => 160000,
                'paidAmount' => 0,
                'remainingAmount' => 160000,
                'paymentScheme' => 'lunas',
                'paymentStatus' => 'belum_bayar',
                'status' => 'menunggu_pembayaran',
                'bookingSource' => 'online',
                'paymentProof' => null,
                'paymentProofLabel' => null,
                'createdAt' => $today->copy()->subHours(3)->toIso8601String(),
                'adminNotes' => null,
            ],
            [
                'id' => 'bkg-010',
                'code' => $codePrefix($dMinus2, '010'),
                'customerId' => 'user-2',
                'customerName' => 'Siti Rahayu',
                'customerEmail' => 'siti@example.com',
                'customerPhone' => '08234567890',
                'courtId' => 'court-2',
                'courtName' => 'Lapangan B',
                'date' => $dMinus2,
                'startHour' => 17,
                'endHour' => 19,
                'totalPrice' => 160000,
                'paidAmount' => 160000,
                'remainingAmount' => 0,
                'paymentScheme' => 'lunas',
                'paymentStatus' => 'lunas',
                'status' => 'selesai',
                'bookingSource' => 'online',
                'paymentProof' => '/images/WhatsApp_Image_2026-12-03_at_16.44.39.jpeg',
                'paymentProofLabel' => 'Transfer BCA Lunas — Rp 160.000',
                'createdAt' => $today->copy()->subDays(3)->toIso8601String(),
                'adminNotes' => null,
            ],
            [
                'id' => 'bkg-011',
                'code' => $codePrefix($dPlus3, '011'),
                'customerId' => 'user-6',
                'customerName' => 'Lina Susanti',
                'customerEmail' => 'lina@example.com',
                'customerPhone' => '08678901234',
                'courtId' => 'court-2',
                'courtName' => 'Lapangan B',
                'date' => $dPlus3,
                'startHour' => 9,
                'endHour' => 11,
                'totalPrice' => 160000,
                'paidAmount' => 160000,
                'remainingAmount' => 0,
                'paymentScheme' => 'lunas',
                'paymentStatus' => 'lunas',
                'status' => 'dikonfirmasi',
                'bookingSource' => 'offline',
                'paymentProof' => null,
                'paymentProofLabel' => 'Pembayaran Tunai Kasir (Lunas) — Rp 160.000',
                'createdAt' => $today->copy()->subHours(6)->toIso8601String(),
                'adminNotes' => 'Member rutin pagi.',
            ],
        ];
    }

    public static function defaultBackupHistory(): array
    {
        $now = Carbon::now('Asia/Jakarta');

        return [
            [
                'id' => 'bkp-003',
                'filename' => 'lebah_badminton_backup_' . $now->copy()->subDays(1)->format('Y-m-d_His') . '.json',
                'format' => 'JSON',
                'size' => '148 KB',
                'tables' => 'Pelanggan, Lapangan, Booking, Pembayaran',
                'createdBy' => 'H. Hendra Wijaya (Owner)',
                'createdAt' => $now->copy()->subDays(1)->format('d M Y, H:i') . ' WIB',
                'status' => 'Berhasil',
            ],
            [
                'id' => 'bkp-002',
                'filename' => 'lebah_badminton_backup_' . $now->copy()->subDays(7)->format('Y-m-d_091500') . '.sql',
                'format' => 'SQL',
                'size' => '312 KB',
                'tables' => 'Pelanggan, Lapangan, Booking, Pembayaran',
                'createdBy' => 'Admin Lebah Badminton',
                'createdAt' => $now->copy()->subDays(7)->format('d M Y, 09:15') . ' WIB',
                'status' => 'Berhasil',
            ],
            [
                'id' => 'bkp-001',
                'filename' => 'lebah_badminton_backup_' . $now->copy()->subDays(14)->format('Y-m-d_213000') . '.sql',
                'format' => 'SQL',
                'size' => '294 KB',
                'tables' => 'Pelanggan, Lapangan, Booking, Pembayaran',
                'createdBy' => 'Admin Lebah Badminton',
                'createdAt' => $now->copy()->subDays(14)->format('d M Y, 21:30') . ' WIB',
                'status' => 'Berhasil',
            ],
        ];
    }

    public static function analyticsData(): array
    {
        return [
            'hourly' => [
                ['hour' => 7, 'label' => '07:00', 'occupancy' => 42, 'revenue' => 1680000, 'sessions' => 21],
                ['hour' => 8, 'label' => '08:00', 'occupancy' => 65, 'revenue' => 2600000, 'sessions' => 32],
                ['hour' => 9, 'label' => '09:00', 'occupancy' => 68, 'revenue' => 2720000, 'sessions' => 34],
                ['hour' => 10, 'label' => '10:00', 'occupancy' => 52, 'revenue' => 2080000, 'sessions' => 26],
                ['hour' => 11, 'label' => '11:00', 'occupancy' => 28, 'revenue' => 1120000, 'sessions' => 14],
                ['hour' => 12, 'label' => '12:00', 'occupancy' => 18, 'revenue' => 720000, 'sessions' => 9],
                ['hour' => 13, 'label' => '13:00', 'occupancy' => 20, 'revenue' => 800000, 'sessions' => 10],
                ['hour' => 14, 'label' => '14:00', 'occupancy' => 24, 'revenue' => 960000, 'sessions' => 12],
                ['hour' => 15, 'label' => '15:00', 'occupancy' => 46, 'revenue' => 1840000, 'sessions' => 23],
                ['hour' => 16, 'label' => '16:00', 'occupancy' => 72, 'revenue' => 2880000, 'sessions' => 36],
                ['hour' => 17, 'label' => '17:00', 'occupancy' => 85, 'revenue' => 3400000, 'sessions' => 42],
                ['hour' => 18, 'label' => '18:00', 'occupancy' => 92, 'revenue' => 3680000, 'sessions' => 46],
                ['hour' => 19, 'label' => '19:00', 'occupancy' => 96, 'revenue' => 3840000, 'sessions' => 48],
                ['hour' => 20, 'label' => '20:00', 'occupancy' => 95, 'revenue' => 3800000, 'sessions' => 47],
                ['hour' => 21, 'label' => '21:00', 'occupancy' => 88, 'revenue' => 3520000, 'sessions' => 44],
                ['hour' => 22, 'label' => '22:00', 'occupancy' => 54, 'revenue' => 2160000, 'sessions' => 27],
            ],
            'daily' => [
                ['label' => 'Sen', 'occupancy' => 54, 'revenue' => 1840000],
                ['label' => 'Sel', 'occupancy' => 61, 'revenue' => 2200000],
                ['label' => 'Rab', 'occupancy' => 57, 'revenue' => 1960000],
                ['label' => 'Kam', 'occupancy' => 68, 'revenue' => 2560000],
                ['label' => 'Jum', 'occupancy' => 79, 'revenue' => 3120000],
                ['label' => 'Sab', 'occupancy' => 94, 'revenue' => 4400000],
                ['label' => 'Min', 'occupancy' => 88, 'revenue' => 3840000],
            ],
            'monthly' => [
                ['label' => 'Jul', 'occupancy' => 58, 'revenue' => 41200000],
                ['label' => 'Agu', 'occupancy' => 64, 'revenue' => 45600000],
                ['label' => 'Sep', 'occupancy' => 62, 'revenue' => 44100000],
                ['label' => 'Okt', 'occupancy' => 69, 'revenue' => 49200000],
                ['label' => 'Nov', 'occupancy' => 74, 'revenue' => 52800000],
                ['label' => 'Des', 'occupancy' => 78, 'revenue' => 55900000],
            ],
            'quiet_hours' => [
                [
                    'slot' => '12:00 – 13:00 WIB',
                    'occupancy' => 18,
                    'promoIdea' => 'Paket Makan Siang Hemat: Diskon 25% (Rp 60.000/jam) untuk pelajar & karyawan sekitar Ciledug.',
                ],
                [
                    'slot' => '13:00 – 14:00 WIB',
                    'occupancy' => 20,
                    'promoIdea' => 'Main 2 Jam Gratis 1 Jam (Senin–Kamis) khusus slot siang hari.',
                ],
                [
                    'slot' => '14:00 – 15:00 WIB',
                    'occupancy' => 24,
                    'promoIdea' => 'Happy Hour Komunitas / Sparring Klub: Tarif flat Rp 65.000/jam + gratis 2 kok.',
                ],
                [
                    'slot' => '11:00 – 12:00 WIB',
                    'occupancy' => 28,
                    'promoIdea' => 'Promo Latihan Pagi-Siang (Pre-Lunch) potongan Rp 15.000/jam via booking online.',
                ],
            ],
        ];
    }

    public static function getState(): array
    {
        if (!session()->has(self::SESSION_KEY)) {
            session()->put(self::SESSION_KEY, [
                'courts' => self::defaultCourts(),
                'users' => self::defaultUsers(),
                'bookings' => self::defaultBookings(),
                'backups' => self::defaultBackupHistory(),
                'activeUserId' => 'current-user',
            ]);
        }

        return session()->get(self::SESSION_KEY);
    }

    public static function saveState(array $state): void
    {
        session()->put(self::SESSION_KEY, $state);
    }

    public static function getUserByRole(string $role): array
    {
        $state = self::getState();
        foreach ($state['users'] as $u) {
            if ($u['role'] === $role) {
                return $u;
            }
        }
        return $state['users'][0];
    }

    public static function getActiveUser(?string $preferredRole = null): array
    {
        $state = self::getState();
        $activeId = $state['activeUserId'] ?? 'current-user';
        $active = null;
        foreach ($state['users'] as $u) {
            if ($u['id'] === $activeId) {
                $active = $u;
                break;
            }
        }
        if (!$active) {
            $active = $state['users'][0];
        }

        // For seamless preview of customer vs admin/owner routes without blocking redirects:
        if ($preferredRole === 'admin_panel' && !in_array($active['role'], ['admin', 'owner'], true)) {
            return self::getUserByRole('admin');
        }
        if ($preferredRole === 'customer' && $active['role'] !== 'customer') {
            return self::getUserByRole('customer');
        }

        return $active;
    }

    public static function formatCurrency(int|float $amount): string
    {
        return 'Rp ' . number_format((int) $amount, 0, ',', '.');
    }

    public static function formatDateIndo(string $dateStr): string
    {
        return Carbon::parse($dateStr, 'Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y');
    }

    public static function formatTime(int $hour): string
    {
        return str_pad((string) $hour, 2, '0', STR_PAD_LEFT) . ':00';
    }
}
