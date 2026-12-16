<?php

namespace App\Http\Controllers;

use App\Services\MidtransPaymentConfirmationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, MidtransPaymentConfirmationService $paymentConfirmationService): JsonResponse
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

        $serverKey = (string) config('midtrans.server_key');
        $expectedSignature = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey,
        );

        if ($serverKey === '' || ! hash_equals($expectedSignature, $payload['signature_key'])) {
            return response()->json(['message' => 'Signature Midtrans tidak valid.'], 403);
        }

        $result = $paymentConfirmationService->applyTransactionStatus($payload, 'notifikasi Midtrans');

        if ($result === 'amount_mismatch') {
            return response()->json(['message' => 'Nominal transaksi Midtrans tidak sesuai dengan total booking.'], 422);
        }

        return response()->json(['message' => $result], 200);
    }
}
