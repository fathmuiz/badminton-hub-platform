<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentScheme;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'order_id' => ['required', 'string'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required', 'string', 'max:32'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'fraud_status' => ['nullable', 'string'],
            'payment_type' => ['nullable', 'string', 'max:32'],
            'transaction_id' => ['nullable', 'string'],
        ]);

        $serverKey = (string) config('services.midtrans.server_key');
        $expectedSignature = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey,
        );

        if ($serverKey === '' || ! hash_equals($expectedSignature, $payload['signature_key'])) {
            return response()->json(['message' => 'Signature Midtrans tidak valid.'], 403);
        }

        $result = DB::transaction(function () use ($payload): string {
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
            $paymentType = $payload['payment_type'] ?? null;
            $transactionId = $payload['transaction_id'] ?? null;
            $paidAt = now('Asia/Jakarta');

            $isAcceptedPayment = in_array($transactionStatus, ['settlement', 'capture'], true)
                && ($transactionStatus !== 'capture' || in_array($payload['fraud_status'] ?? null, [null, 'accept'], true));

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
                        'notes' => 'Pembayaran dikonfirmasi oleh notifikasi Midtrans.',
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
                        'notes' => 'Pembayaran dikonfirmasi oleh notifikasi Midtrans.',
                    ]);
                }

                return 'paid';
            }

            $isDeniedCapture = $transactionStatus === 'capture' && ($payload['fraud_status'] ?? null) === 'deny';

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
                        'notes' => 'Status transaksi diterima dari notifikasi Midtrans.',
                    ]);
                }

                return $finalStatus;
            }

            return 'ignored';
        });

        if ($result === 'amount_mismatch') {
            return response()->json(['message' => 'Nominal transaksi Midtrans tidak sesuai dengan total booking.'], 422);
        }

        return response()->json(['message' => $result], 200);
    }

    private function grossAmountMatchesTotal(string $grossAmount, int $expectedAmount): bool
    {
        if (preg_match('/^(\\d+)(?:\\.(\\d{1,2}))?$/D', $grossAmount, $matches) !== 1) {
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
