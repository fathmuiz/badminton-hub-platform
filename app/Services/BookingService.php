<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentScheme;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\PaymentTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingService
{
    public const PAYMENT_HOLD_MINUTES = 15;

    public const PRICE_PER_HOUR = Court::PRICE_PER_HOUR;

    public function syncCompletedBookings(): int
    {
        $cutoff = now('Asia/Jakarta')->subMinutes(Booking::COMPLETION_GRACE_MINUTES);

        return Booking::query()
            ->where('status', BookingStatus::Dikonfirmasi->value)
            ->where('payment_status', PaymentStatus::Lunas->value)
            ->where(function ($query) use ($cutoff): void {
                $query->where('date', '<', $cutoff->toDateString())
                    ->orWhere(function ($query) use ($cutoff): void {
                        $query->whereDate('date', $cutoff->toDateString())
                            ->where('end_hour', '<=', $cutoff->hour);
                    });
            })
            ->update(['status' => BookingStatus::Selesai->value]);
    }

    public function expirePaymentHolds(): int
    {
        $expirationCutoff = now('Asia/Jakarta')->subMinutes(Booking::PAYMENT_HOLD_GRACE_MINUTES);

        return DB::transaction(function () use ($expirationCutoff): int {
            $expiredBookings = Booking::query()
                ->where('status', BookingStatus::MenungguPembayaran->value)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<', $expirationCutoff)
                ->lockForUpdate()
                ->get();

            foreach ($expiredBookings as $booking) {
                $booking->paymentTransactions()
                    ->whereIn('status', ['pending', 'waiting_verification'])
                    ->update(['status' => 'expired', 'updated_at' => now()]);

                $booking->update([
                    'status' => BookingStatus::Dibatalkan,
                    'admin_notes' => 'Hold pembayaran kedaluwarsa; slot dilepas otomatis.',
                ]);
            }

            return $expiredBookings->count();
        });
    }

    /**
     * @return Collection<int, Booking>
     */
    public function getSlotLockingBookingsFrom(string $date): Collection
    {
        return Booking::query()
            ->whereIn('status', BookingStatus::slotLockingValues())
            ->where(function ($query): void {
                $query->where('status', '!=', BookingStatus::MenungguPembayaran->value)
                    ->orWhereNull('expires_at')
                    ->orWhere('expires_at', '>=', now('Asia/Jakarta')->subMinutes(Booking::PAYMENT_HOLD_GRACE_MINUTES));
            })
            ->where('date', '>=', $date)
            ->get();
    }

    public function hasSlotConflict(
        int $courtId,
        string $date,
        int $startHour,
        int $endHour,
        ?int $ignoreBookingId = null,
    ): bool {
        return Booking::query()
            ->where('court_id', $courtId)
            ->whereDate('date', $date)
            ->whereIn('status', BookingStatus::slotLockingValues())
            ->where(function ($query): void {
                $query->where('status', '!=', BookingStatus::MenungguPembayaran->value)
                    ->orWhereNull('expires_at')
                    ->orWhere('expires_at', '>=', now('Asia/Jakarta')->subMinutes(Booking::PAYMENT_HOLD_GRACE_MINUTES));
            })
            ->when($ignoreBookingId !== null, function ($query) use ($ignoreBookingId): void {
                $query->where('id', '!=', $ignoreBookingId);
            })
            ->where('start_hour', '<', $endHour)
            ->where('end_hour', '>', $startHour)
            ->exists();
    }

    public function generateBookingCode(string $date): string
    {
        $compactDate = str_replace('-', '', $date);
        $prefix = "LB-{$compactDate}-";

        $existingCount = Booking::query()
            ->where('code', 'like', "{$prefix}%")
            ->count();

        $sequence = $existingCount + 1;
        do {
            $code = $prefix . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Booking::query()->where('code', $code)->exists());

        return $code;
    }

    private function generateMidtransOrderId(): string
    {
        do {
            $orderId = 'GOR-' . now('Asia/Jakarta')->format('Ymd') . '-' . Str::upper(Str::random(4));
        } while (Booking::query()->where('order_id', $orderId)->exists());

        return $orderId;
    }

    public function createOnlineBooking(
        User $user,
        int $courtId,
        string $date,
        int $startHour,
        int $endHour,
    ): Booking {
        $this->validateOperationalHours($startHour, $endHour);

        if (! config('services.midtrans.server_key') || ! config('services.midtrans.client_key')) {
            throw ValidationException::withMessages([
                'payment' => 'Konfigurasi Midtrans belum lengkap. Silakan hubungi administrator.',
            ]);
        }

        $booking = DB::transaction(function () use ($user, $courtId, $date, $startHour, $endHour): Booking {
            $court = Court::query()->whereKey($courtId)->lockForUpdate()->first();

            if (! $court || ! $court->is_active) {
                throw ValidationException::withMessages([
                    'court_id' => 'Lapangan yang dipilih sedang tidak tersedia.',
                ]);
            }

            $nowJakarta = now('Asia/Jakarta');

            if ($date === $nowJakarta->toDateString() && $startHour <= $nowJakarta->hour) {
                throw ValidationException::withMessages([
                    'start_hour' => 'Slot jam yang dipilih sudah lewat. Silakan pilih jam lain.',
                ]);
            }

            if ($this->hasSlotConflict($court->id, $date, $startHour, $endHour)) {
                throw ValidationException::withMessages([
                    'start_hour' => 'Slot jam yang dipilih sudah terisi. Silakan pilih jam lain.',
                ]);
            }

            $hours = $endHour - $startHour;
            $totalPrice = $hours * self::PRICE_PER_HOUR;
            $orderId = $this->generateMidtransOrderId();

            $booking = Booking::query()->create([
                'code' => $this->generateBookingCode($date),
                'order_id' => $orderId,
                'user_id' => $user->id,
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'customer_phone' => $user->phone ?: '-',
                'court_id' => $court->id,
                'court_name' => $court->name,
                'date' => $date,
                'start_hour' => $startHour,
                'end_hour' => $endHour,
                'total_price' => $totalPrice,
                'paid_amount' => 0,
                'remaining_amount' => $totalPrice,
                'payment_scheme' => PaymentScheme::Lunas,
                'payment_status' => PaymentStatus::BelumBayar,
                'status' => BookingStatus::MenungguPembayaran,
                'booking_source' => BookingSource::Online,
            ]);
            $expiresAt = $booking->created_at->copy()->addMinutes(self::PAYMENT_HOLD_MINUTES);
            $booking->update(['expires_at' => $expiresAt]);

            $booking->paymentTransactions()->create([
                'channel' => 'qris',
                'purpose' => 'full',
                'amount' => $totalPrice,
                'status' => 'pending',
                'provider' => 'midtrans',
                'provider_order_id' => $orderId,
                'expires_at' => $expiresAt,
                'notes' => 'Menunggu pembayaran melalui Midtrans Snap.',
            ]);

            return $booking;
        });

        try {
            $snapToken = app(MidtransSnapService::class)->createToken($booking);

            return DB::transaction(function () use ($booking, $snapToken): Booking {
                $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($booking->status !== BookingStatus::MenungguPembayaran) {
                    return $booking;
                }

                $booking->update(['snap_token' => $snapToken]);

                return $booking->fresh();
            });
        } catch (Throwable $exception) {
            Log::warning('Gagal membuat transaksi Midtrans Snap.', [
                'order_id' => $booking->order_id,
                'exception' => $exception->getMessage(),
            ]);

            DB::transaction(function () use ($booking): void {
                $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->first();

                if (! $lockedBooking || $lockedBooking->status !== BookingStatus::MenungguPembayaran) {
                    return;
                }

                $lockedBooking->update([
                    'status' => BookingStatus::Dibatalkan,
                    'admin_notes' => 'Transaksi Midtrans gagal dibuat; slot dilepas otomatis.',
                ]);
                $lockedBooking->paymentTransactions()
                    ->where('provider_order_id', $booking->order_id)
                    ->update(['status' => 'failed', 'updated_at' => now()]);
            });

            throw ValidationException::withMessages([
                'payment' => 'Pembayaran belum dapat dibuat. Silakan coba kembali beberapa saat lagi.',
            ]);
        }
    }

    public function regenerateSnapToken(Booking $booking): Booking
    {
        if (! config('services.midtrans.server_key') || ! config('services.midtrans.client_key')) {
            throw ValidationException::withMessages([
                'payment' => 'Konfigurasi Midtrans belum lengkap. Silakan hubungi administrator.',
            ]);
        }

        [$bookingForToken, $previousOrderId, $newOrderId] = DB::transaction(function () use ($booking): array {
            $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $this->assertCanRegenerateSnapToken($lockedBooking);

            $previousOrderId = (string) $lockedBooking->order_id;
            $newOrderId = $this->generateMidtransOrderId();
            $bookingForToken = clone $lockedBooking;
            $bookingForToken->order_id = $newOrderId;

            return [$bookingForToken, $previousOrderId, $newOrderId];
        });

        try {
            $snapToken = app(MidtransSnapService::class)->createToken($bookingForToken);
        } catch (Throwable $exception) {
            Log::warning('Gagal membuat ulang transaksi Midtrans Snap.', [
                'booking_id' => $booking->id,
                'order_id' => $newOrderId,
                'exception' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'payment' => 'Metode pembayaran belum dapat diperbarui. Silakan coba kembali beberapa saat lagi.',
            ]);
        }

        return DB::transaction(function () use ($booking, $previousOrderId, $newOrderId, $snapToken): Booking {
            $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $this->assertCanRegenerateSnapToken($lockedBooking);

            if ((string) $lockedBooking->order_id !== $previousOrderId) {
                throw ValidationException::withMessages([
                    'payment' => 'Transaksi pembayaran baru saja diperbarui. Silakan muat ulang halaman.',
                ]);
            }

            $payment = PaymentTransaction::query()
                ->where('booking_id', $lockedBooking->id)
                ->where('provider', 'midtrans')
                ->where('provider_order_id', $previousOrderId)
                ->lockForUpdate()
                ->first();

            $lockedBooking->update([
                'order_id' => $newOrderId,
                'snap_token' => $snapToken,
            ]);

            if ($payment) {
                $payment->update([
                    'provider_order_id' => $newOrderId,
                    'status' => 'pending',
                    'notes' => 'Metode pembayaran diperbarui melalui Midtrans Snap.',
                ]);
            } else {
                $lockedBooking->paymentTransactions()->create([
                    'channel' => 'qris',
                    'purpose' => 'full',
                    'amount' => (int) $lockedBooking->total_price,
                    'status' => 'pending',
                    'provider' => 'midtrans',
                    'provider_order_id' => $newOrderId,
                    'expires_at' => $lockedBooking->expires_at,
                    'notes' => 'Menunggu pembayaran melalui Midtrans Snap.',
                ]);
            }

            return $lockedBooking->fresh();
        });
    }

    private function assertCanRegenerateSnapToken(Booking $booking): void
    {
        if ($booking->status !== BookingStatus::MenungguPembayaran) {
            throw ValidationException::withMessages([
                'payment' => 'Status booking ini tidak lagi menunggu pembayaran.',
            ]);
        }

        if (! $booking->expires_at || $booking->expires_at->lte(now('Asia/Jakarta'))) {
            throw ValidationException::withMessages([
                'payment' => 'Waktu pembayaran booking ini sudah kedaluwarsa. Silakan buat booking baru.',
            ]);
        }
    }

    public function createOfflineBooking(
        int $courtId,
        string $date,
        int $startHour,
        int $endHour,
        string $customerName,
        string $customerPhone,
        string $paymentType,
        User $admin,
    ): Booking {
        if (! in_array($paymentType, ['belum_bayar', 'lunas'], true)) {
            throw ValidationException::withMessages([
                'payment_type' => 'Tipe pembayaran harus Belum Bayar atau Lunas.',
            ]);
        }

        $this->validateOperationalHours($startHour, $endHour);
        $this->validateBookingTimeNotPassed($date, $startHour);

        return DB::transaction(function () use ($courtId, $date, $startHour, $endHour, $customerName, $customerPhone, $paymentType, $admin): Booking {
            $court = Court::query()->whereKey($courtId)->lockForUpdate()->first();

            if (! $court || ! $court->is_active) {
                throw ValidationException::withMessages([
                    'court_id' => 'Lapangan yang dipilih tidak aktif.',
                ]);
            }

            if ($this->hasSlotConflict($court->id, $date, $startHour, $endHour)) {
                throw ValidationException::withMessages([
                    'hours' => 'Sebagian atau seluruh slot jam yang dipilih sudah terisi.',
                ]);
            }

            $hours = $endHour - $startHour;
            $totalPrice = $hours * self::PRICE_PER_HOUR;
            $paidAmount = $paymentType === 'lunas' ? $totalPrice : 0;
            $paymentStatus = $this->paymentStatusForAmount($paidAmount, $totalPrice);
            $paymentScheme = PaymentScheme::Lunas;
            $bookingStatus = $paidAmount === 0
                ? BookingStatus::MenungguPembayaran
                : BookingStatus::Dikonfirmasi;

            $booking = Booking::query()->create([
                'code' => $this->generateBookingCode($date),
                'user_id' => null,
                'customer_name' => trim($customerName),
                'customer_email' => '-',
                'customer_phone' => trim($customerPhone),
                'court_id' => $court->id,
                'court_name' => $court->name,
                'date' => $date,
                'start_hour' => $startHour,
                'end_hour' => $endHour,
                'total_price' => $totalPrice,
                'paid_amount' => 0,
                'remaining_amount' => $totalPrice,
                'payment_scheme' => $paymentScheme,
                'payment_status' => PaymentStatus::BelumBayar,
                'status' => $bookingStatus,
                'expires_at' => $paidAmount === 0
                    ? now('Asia/Jakarta')->addMinutes(self::PAYMENT_HOLD_MINUTES)
                    : null,
                'booking_source' => BookingSource::Offline,
                'admin_notes' => 'Booking offline via Kasir / WhatsApp GOR.',
            ]);

            if ($paidAmount > 0) {
                PaymentTransaction::query()->create([
                    'booking_id' => $booking->id,
                    'channel' => 'cash',
                    'purpose' => 'full',
                    'amount' => $paidAmount,
                    'status' => 'paid',
                    'provider' => 'manual',
                    'paid_at' => now('Asia/Jakarta'),
                    'verified_by' => $admin->id,
                    'verified_at' => now('Asia/Jakarta'),
                    'notes' => 'Pembayaran tunai dicatat saat booking offline dibuat.',
                ]);

                $booking->update([
                    'paid_amount' => $paidAmount,
                    'remaining_amount' => max(0, $totalPrice - $paidAmount),
                    'payment_status' => $paymentStatus,
                ]);
            }

            return $booking->fresh();
        });
    }

    public function submitPaymentMethod(Booking $booking, string $paymentMethod): Booking
    {
        if (! in_array($paymentMethod, ['qris', 'cash'], true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran harus QRIS atau Tunai Kasir.',
            ]);
        }

        return DB::transaction(function () use ($booking, $paymentMethod): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== BookingStatus::MenungguPembayaran) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Status booking ini tidak lagi menunggu pembayaran.',
                ]);
            }

            if ($booking->expires_at && $booking->expires_at->copy()->addMinutes(Booking::PAYMENT_HOLD_GRACE_MINUTES)->lte(now('Asia/Jakarta'))) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Waktu pembayaran booking ini sudah kedaluwarsa. Silakan buat booking baru.',
                ]);
            }

            PaymentTransaction::query()->create([
                'booking_id' => $booking->id,
                'channel' => $paymentMethod,
                'purpose' => 'full',
                'amount' => (int) $booking->total_price,
                'status' => 'waiting_verification',
                'provider' => 'manual',
                'notes' => $paymentMethod === 'qris'
                    ? 'Pembayaran QRIS menunggu konfirmasi admin.'
                    : 'Pembayaran tunai kasir menunggu konfirmasi admin.',
            ]);

            $booking->update([
                'payment_scheme' => PaymentScheme::Lunas,
                'status' => BookingStatus::MenungguVerifikasi,
                'expires_at' => null,
                'payment_proof' => null,
                'payment_proof_label' => null,
            ]);

            return $booking->fresh();
        });
    }

    public function cancelBooking(Booking $booking, string $reason = 'Dibatalkan oleh pelanggan.'): Booking
    {
        if ($booking->status !== BookingStatus::MenungguPembayaran) {
            throw ValidationException::withMessages([
                'booking' => 'Hanya booking dengan status menunggu pembayaran yang dapat dibatalkan.',
            ]);
        }

        $booking->update([
            'status' => BookingStatus::Dibatalkan,
            'admin_notes' => $reason,
        ]);

        return $booking->fresh();
    }

    public function cancelBookingByAdmin(Booking $booking, User $admin): Booking
    {
        if (in_array($booking->status, [BookingStatus::Selesai, BookingStatus::Dibatalkan], true)) {
            throw ValidationException::withMessages([
                'status' => 'Booking yang sudah selesai atau dibatalkan tidak dapat dibatalkan kembali.',
            ]);
        }

        $booking->update([
            'status' => BookingStatus::Dibatalkan,
            'expires_at' => null,
            'admin_notes' => 'Dibatalkan / No-Show oleh ' . $admin->name . '.',
        ]);

        return $booking->fresh();
    }

    public function verifyBooking(Booking $booking, User $admin, string $action, ?string $notes = null): Booking
    {
        return DB::transaction(function () use ($booking, $admin, $action, $notes): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== BookingStatus::MenungguVerifikasi) {
                throw ValidationException::withMessages([
                    'status' => 'Booking ini tidak dalam status menunggu verifikasi.',
                ]);
            }

            $transaction = $booking->paymentTransactions()
                ->where('status', 'waiting_verification')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $transaction) {
                throw ValidationException::withMessages([
                    'status' => 'Transaksi pembayaran yang menunggu verifikasi tidak ditemukan.',
                ]);
            }

            if (
                $action === 'approve'
                && ($transaction->purpose !== 'full' || (int) $transaction->amount !== (int) $booking->total_price)
            ) {
                throw ValidationException::withMessages([
                    'action' => 'Hanya pembayaran Lunas 100% dari total harga yang dapat disetujui.',
                ]);
            }

            $verifiedAt = now('Asia/Jakarta');
            $transaction->update([
                'status' => $action === 'approve' ? 'paid' : 'rejected',
                'paid_at' => $action === 'approve' ? $verifiedAt : null,
                'verified_by' => $admin->id,
                'verified_at' => $verifiedAt,
                'notes' => $notes ? trim($notes) : ($action === 'approve'
                    ? 'Pembayaran dikonfirmasi oleh admin/kasir.'
                    : 'Pembayaran tidak dapat dikonfirmasi oleh admin/kasir.'),
            ]);

            $paidAmount = (int) $booking->paymentTransactions()->where('status', 'paid')->sum('amount');
            $paymentStatus = $this->paymentStatusForAmount($paidAmount, (int) $booking->total_price);
            $isRejectedWithoutPreviousPayment = $action === 'reject' && $paidAmount === 0;

            $booking->update([
                'status' => $isRejectedWithoutPreviousPayment
                    ? BookingStatus::Dibatalkan
                    : BookingStatus::Dikonfirmasi,
                'payment_scheme' => PaymentScheme::Lunas,
                'paid_amount' => $paidAmount,
                'remaining_amount' => max(0, (int) $booking->total_price - $paidAmount),
                'payment_status' => $paymentStatus,
                'verified_by' => $admin->id,
                'verified_at' => $verifiedAt,
                'admin_notes' => $notes ? trim($notes) : ($action === 'approve'
                    ? $booking->admin_notes
                    : 'Pembayaran tidak dapat dikonfirmasi oleh admin/kasir.'),
            ]);

            return $booking->fresh();
        });
    }


    public function markCompleted(Booking $booking): Booking
    {
        if ($booking->status !== BookingStatus::Dikonfirmasi) {
            throw ValidationException::withMessages([
                'status' => 'Hanya booking yang sudah dikonfirmasi yang dapat ditandai selesai.',
            ]);
        }

        if ($booking->payment_status !== PaymentStatus::Lunas) {
            throw ValidationException::withMessages([
                'payment_status' => 'Booking harus lunas sebelum dapat ditandai selesai.',
            ]);
        }

        $endAt = $booking->date->copy()
            ->setTime((int) $booking->end_hour, 0)
            ->addMinutes(Booking::COMPLETION_GRACE_MINUTES);

        if (now('Asia/Jakarta')->lt($endAt)) {
            throw ValidationException::withMessages([
                'status' => 'Booking hanya dapat ditandai selesai setelah jadwal berakhir dan melewati masa toleransi 15 menit.',
            ]);
        }

        $booking->update([
            'status' => BookingStatus::Selesai,
        ]);

        return $booking->fresh();
    }

    private function validateOperationalHours(int $startHour, int $endHour): void
    {
        if (
            $startHour < GorService::OPENING_HOUR
            || $startHour > GorService::LAST_START_HOUR
            || $endHour <= $startHour
            || $endHour > GorService::CLOSING_HOUR
        ) {
            throw ValidationException::withMessages([
                'hours' => 'Jam booking harus berada di antara pukul 07.00 hingga 22.00; slot mulai terakhir pukul 21.00.',
            ]);
        }
    }

    private function validateBookingTimeNotPassed(string $date, int $startHour): void
    {
        $now = now('Asia/Jakarta');
        $bookingDate = Carbon::parse($date, 'Asia/Jakarta')->startOfDay();
        $slotStart = $bookingDate->copy()->setTime($startHour, 0);

        if (
            $bookingDate->lessThan($now->copy()->startOfDay())
            || ($bookingDate->isToday() && $slotStart->lessThanOrEqualTo($now))
        ) {
            throw ValidationException::withMessages([
                'start_hour' => 'Jam bermain yang dipilih sudah terlewat.',
            ]);
        }
    }

    private function paymentStatusForAmount(int $paidAmount, int $totalPrice): PaymentStatus
    {
        return $paidAmount >= $totalPrice
            ? PaymentStatus::Lunas
            : PaymentStatus::BelumBayar;
    }
}
