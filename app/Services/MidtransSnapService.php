<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransSnapService
{
    public function getTransactionStatus(string $orderId): array
    {
        $serverKey = (string) config('midtrans.server_key');

        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $baseUrl = (bool) config('midtrans.is_production')
            ? 'https://api.midtrans.com/v2/'
            : 'https://api.sandbox.midtrans.com/v2/';
        try {
            $response = Http::acceptJson()
                ->withBasicAuth($serverKey, '')
                ->connectTimeout(3)
                ->timeout(8)
                ->get($baseUrl.rawurlencode($orderId).'/status');
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Tidak dapat terhubung ke Midtrans status API.', 0, $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Midtrans status API mengembalikan HTTP '.$response->status().'.');
        }

        $status = $response->json();

        if (! is_array($status)) {
            throw new RuntimeException('Midtrans tidak mengembalikan data status transaksi yang valid.');
        }

        return $status;
    }

    public function createToken(Booking $booking): string
    {
        $serverKey = (string) config('midtrans.server_key');

        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $isProduction = (bool) config('midtrans.is_production');
        $endpoint = $isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
        $hours = (int) $booking->end_hour - (int) $booking->start_hour;
        $itemName = sprintf(
            'Sewa %s %s %02d-%02d',
            $booking->court_name,
            $booking->date->format('d/m'),
            $booking->start_hour,
            $booking->end_hour,
        );
        $customerDetails = ['first_name' => $booking->customer_name];

        if ($booking->customer_email && filter_var($booking->customer_email, FILTER_VALIDATE_EMAIL)) {
            $customerDetails['email'] = $booking->customer_email;
        }

        if ($booking->customer_phone && $booking->customer_phone !== '-') {
            $customerDetails['phone'] = $booking->customer_phone;
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $booking->order_id,
                'gross_amount' => (int) $booking->total_price,
            ],
            'customer_details' => $customerDetails,
            'item_details' => [[
                'id' => (string) $booking->court_id,
                'price' => BookingService::PRICE_PER_HOUR,
                'quantity' => $hours,
                'name' => Str::limit($itemName, 50, ''),
            ]],

            'credit_card' => [
                'secure' => (bool) config('midtrans.is_3ds', true),
            ],
            'custom_expiry' => [
                'order_time' => $booking->created_at
                    ->copy()
                    ->timezone('Asia/Jakarta')
                    ->format('Y-m-d H:i:s O'),
                'expiry_duration' => BookingService::PAYMENT_HOLD_MINUTES,
                'unit' => 'minute',
            ],
        ];

        if ($isProduction) {
            $payload['enabled_payments'] = ['qris'];
        }

        $response = Http::acceptJson()
            ->asJson()
            ->withBasicAuth($serverKey, '')
            ->connectTimeout(5)
            ->timeout(15)
            ->post($endpoint, $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Midtrans Snap API mengembalikan HTTP '.$response->status().'.');
        }

        $snapToken = $response->json('token');

        if (! is_string($snapToken) || $snapToken === '') {
            throw new RuntimeException('Midtrans tidak mengembalikan Snap token.');
        }

        return $snapToken;
    }
}
