<?php

namespace App\Services;

use Carbon\Carbon;

class GorService
{
    public const OPENING_HOUR = 7;

    public const CLOSING_HOUR = 22;

    public const LAST_START_HOUR = self::CLOSING_HOUR - 1;

    /**
     * @return array{name: string, short_name: string, address: string, short_address: string, phone: string, email: string, hours: string}
     */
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

    /**
     * @return array{bankName: string, accountNumber: string, accountName: string, branchName: string}
     */
    public static function bankInfo(): array
    {
        return [
            'bankName' => 'Bank BCA',
            'accountNumber' => '1234567890',
            'accountName' => 'LEBAH BADMINTON',
            'branchName' => 'Cabang Ciledug, Tangerang',
        ];
    }

    /**
     * @return array<int, int>
     */
    public static function timeSlots(): array
    {
        return range(self::OPENING_HOUR, self::LAST_START_HOUR);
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
