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
            'gross_amount' => ['required', 'string'],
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

            if (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
                $booking->update([
                    'status' => BookingStatus::Dibatalkan,
                    'admin_notes' => 'Transaksi Midtrans '.$transactionStatus.'; slot dilepas otomatis.',
                ]);

                if ($payment) {
                    $payment->update([
                        'channel' => $paymentType ?: $payment->channel,
                        'status' => match ($transactionStatus) {
                            'expire' => 'expired',
                            'cancel' => 'cancelled',
                            default => 'denied',
                        },
                        'provider_transaction_id' => $transactionId,
                        'notes' => 'Status transaksi diterima dari notifikasi Midtrans.',
                    ]);
                }

                return $transactionStatus;
            }

            return 'ignored';
        });

        return response()->json(['message' => $result], 200);
    }
}
