<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentScheme;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MidtransPaymentConfirmationService
{
    public function __construct(private MidtransSnapService $midtransSnapService) {}

    public function simulateSandboxPayment(Booking $booking): string
    {
        if ((bool) config('midtrans.is_production')) {
            throw new RuntimeException('Simulasi pembayaran hanya tersedia di mode Sandbox.');
        }

        if (! $booking->order_id) {
            return 'booking_not_pending';
        }

        return $this->applyTransactionStatus([
            'order_id' => $booking->order_id,
            'gross_amount' => (string) $booking->total_price,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'transaction_id' => 'sandbox-simulation-'.$booking->order_id,
        ], 'simulasi pembayaran Sandbox');
    }

    public function verify(Booking $booking): string
    {
        $booking->refresh();

        if ($booking->payment_status === PaymentStatus::Lunas) {
            return 'already_paid';
        }

        if ($booking->status !== BookingStatus::MenungguPembayaran || ! $booking->order_id) {
            return 'booking_not_pending';
        }

        $midtransStatus = $this->midtransSnapService->getTransactionStatus($booking->order_id);

        if (($midtransStatus['order_id'] ?? null) !== $booking->order_id) {
            throw new RuntimeException('Order ID pada respons status Midtrans tidak sesuai.');
        }

        $grossAmount = $midtransStatus['gross_amount'] ?? null;
        $transactionStatus = $midtransStatus['transaction_status'] ?? null;

        if ((! is_string($grossAmount) && ! is_int($grossAmount) && ! is_float($grossAmount)) || ! is_string($transactionStatus)) {
            throw new RuntimeException('Respons status Midtrans tidak lengkap.');
        }

        return $this->applyTransactionStatus([
            'order_id' => $booking->order_id,
            'gross_amount' => (string) $grossAmount,
            'transaction_status' => $transactionStatus,
            'fraud_status' => is_string($midtransStatus['fraud_status'] ?? null) ? $midtransStatus['fraud_status'] : null,
            'payment_type' => is_string($midtransStatus['payment_type'] ?? null) ? $midtransStatus['payment_type'] : null,
            'transaction_id' => is_string($midtransStatus['transaction_id'] ?? null) ? $midtransStatus['transaction_id'] : null,
        ], 'verifikasi aktif Midtrans');
    }

    /**
     * @param array{
     *     order_id: string,
     *     gross_amount: string,
     *     transaction_status: string,
     *     fraud_status?: string|null,
     *     payment_type?: string|null,
     *     transaction_id?: string|null
     * } $payload
     */
    public function applyTransactionStatus(array $payload, string $source): string
    {
        return DB::transaction(function () use ($payload, $source): string {
            $booking = Booking::query()
                ->where('order_id', $payload['order_id'])
                ->lockForUpdate()
                ->first();

            if (! $booking) {
                return 'booking_not_found';
            }

            if ($booking->payment_status === PaymentStatus::Lunas) {
                return 'already_paid';
            }

            if ($booking->status !== BookingStatus::MenungguPembayaran) {
                return 'booking_not_pending';
            }

            if (! $this->grossAmountMatchesTotal($payload['gross_amount'], (int) $booking->total_price)) {
                return 'amount_mismatch';
            }

            $payment = PaymentTransaction::query()
                ->where('booking_id', $booking->id)
                ->where('provider_order_id', $payload['order_id'])
                ->lockForUpdate()
                ->first();
            $transactionStatus = strtolower($payload['transaction_status']);
            $fraudStatus = strtolower($payload['fraud_status'] ?? '');
            $paymentType = $payload['payment_type'] ?? null;
            $transactionId = $payload['transaction_id'] ?? null;
            $paidAt = now('Asia/Jakarta');
            $isAcceptedPayment = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

            if ($isAcceptedPayment) {
                $booking->update([
                    'status' => BookingStatus::Dikonfirmasi,
                    'payment_status' => PaymentStatus::Lunas,
                    'payment_scheme' => PaymentScheme::Lunas,
                    'paid_amount' => (int) $booking->total_price,
                    'remaining_amount' => 0,
                    'payment_type' => $paymentType,
                    'midtrans_transaction_id' => $transactionId,
                    'paid_at' => $paidAt,
                    'expires_at' => null,
                ]);

                if ($payment) {
                    $payment->update([
                        'channel' => $paymentType ?: $payment->channel,
                        'status' => 'paid',
                        'provider' => 'midtrans',
                        'provider_transaction_id' => $transactionId,
                        'paid_at' => $paidAt,
                        'notes' => 'Pembayaran dikonfirmasi oleh '.$source.'.',
                    ]);
                } else {
                    $booking->paymentTransactions()->create([
                        'channel' => $paymentType ?: 'midtrans',
                        'purpose' => 'full',
                        'amount' => (int) $booking->total_price,
                        'status' => 'paid',
                        'provider' => 'midtrans',
                        'provider_order_id' => $payload['order_id'],
                        'provider_transaction_id' => $transactionId,
                        'paid_at' => $paidAt,
                        'notes' => 'Pembayaran dikonfirmasi oleh '.$source.'.',
                    ]);
                }

                return 'paid';
            }

            $isDeniedCapture = $transactionStatus === 'capture' && $fraudStatus === 'deny';

            if (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true) || $isDeniedCapture) {
                $finalStatus = $isDeniedCapture ? 'deny' : $transactionStatus;

                $booking->update([
                    'status' => BookingStatus::Dibatalkan,
                    'expires_at' => null,
                    'admin_notes' => 'Transaksi Midtrans '.$finalStatus.'; slot dilepas otomatis.',
                ]);

                if ($payment) {
                    $payment->update([
                        'channel' => $paymentType ?: $payment->channel,
                        'status' => match ($finalStatus) {
                            'expire' => 'expired',
                            'cancel' => 'cancelled',
                            default => 'denied',
                        },
                        'provider_transaction_id' => $transactionId,
                        'notes' => 'Status transaksi diterima dari '.$source.'.',
                    ]);
                }

                return $finalStatus;
            }

            return 'ignored';
        });
    }

    private function grossAmountMatchesTotal(string $grossAmount, int $expectedAmount): bool
    {
        if (preg_match('/^(\d+)(?:\.(\d{1,2}))?$/D', $grossAmount, $matches) !== 1) {
            return false;
        }

        $wholeAmount = filter_var($matches[1], FILTER_VALIDATE_INT);

        if ($wholeAmount === false || $wholeAmount > intdiv(PHP_INT_MAX, 100)) {
            return false;
        }

        $fractionalCents = (int) str_pad($matches[2] ?? '', 2, '0');

        return ($wholeAmount * 100) + $fractionalCents === $expectedAmount * 100;
    }
}
