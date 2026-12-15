<?php

namespace App\Enums;

enum BookingStatus: string
{
    case MenungguPembayaran = 'menunggu_pembayaran';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Dikonfirmasi = 'dikonfirmasi';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function locksSlot(): bool
    {
        return match ($this) {
            self::MenungguPembayaran, self::MenungguVerifikasi, self::Dikonfirmasi => true,
            self::Selesai, self::Dibatalkan => false,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function slotLockingValues(): array
    {
        return array_values(array_map(
            static fn (self $status): string => $status->value,
            array_filter(self::cases(), static fn (self $status): bool => $status->locksSlot()),
        ));
    }
}
