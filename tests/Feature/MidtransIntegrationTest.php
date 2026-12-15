<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Court;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MidtransIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-test';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => self::SERVER_KEY,
            'services.midtrans.client_key' => 'SB-Mid-client-test',
            'services.midtrans.is_production' => false,
        ]);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-test-token'], 200),
        ]);
    }

    public function test_online_booking_creates_a_snap_token_and_uses_a_fifteen_minute_expiry(): void
    {
        $booking = $this->createBooking();

        $this->assertSame('snap-test-token', $booking->snap_token);
        $this->assertMatchesRegularExpression('/^GOR-\d{8}-[A-Z0-9]{4}$/', $booking->order_id);
        $this->assertSame(55000, $booking->total_price);
        $this->assertNotNull($booking->expires_at);

        Http::assertSent(function ($request): bool {
            $data = $request->data();

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $data['transaction_details']['gross_amount'] === 55000
                && ! array_key_exists('enabled_payments', $data)
                && $data['custom_expiry']['expiry_duration'] === 15
                && $data['custom_expiry']['unit'] === 'minute'
                && $data['item_details'][0]['price'] === 55000;
        });
    }

    public function test_customer_can_regenerate_snap_token_without_extending_payment_hold(): void
    {
        $booking = $this->createBooking();
        $previousOrderId = $booking->order_id;
        $expiresAt = $booking->expires_at->format('Y-m-d H:i:s');
        $customer = User::query()->findOrFail($booking->user_id);

        $response = $this->actingAs($customer)
            ->postJson(route('customer.payment.regenerate', ['bookingId' => $booking->id]));

        $booking->refresh();
        $response->assertOk()
            ->assertJsonPath('orderId', $booking->order_id)
            ->assertJsonPath('snapToken', 'snap-test-token');
        $this->assertNotSame($previousOrderId, $booking->order_id);
        $this->assertSame($expiresAt, $booking->expires_at->format('Y-m-d H:i:s'));
        $this->assertSame('snap-test-token', $booking->snap_token);
        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'provider' => 'midtrans',
            'provider_order_id' => $booking->order_id,
            'expires_at' => $expiresAt,
            'status' => 'pending',
        ]);

        Http::assertSent(function ($request) use ($booking): bool {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->data()['transaction_details']['order_id'] === $booking->order_id;
        });
    }

    public function test_customer_cannot_regenerate_snap_token_after_payment_hold_expires(): void
    {
        $booking = $this->createBooking();
        $previousOrderId = $booking->order_id;
        $previousSnapToken = $booking->snap_token;
        $customer = User::query()->findOrFail($booking->user_id);
        $this->travelTo($booking->expires_at->copy()->addSecond());

        $this->actingAs($customer)
            ->postJson(route('customer.payment.regenerate', ['bookingId' => $booking->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('payment');

        $booking->refresh();
        $this->assertSame($previousOrderId, $booking->order_id);
        $this->assertSame($previousSnapToken, $booking->snap_token);
    }

    public function test_production_snap_request_only_enables_qris(): void
    {
        config(['services.midtrans.is_production' => true]);
        Http::fake([
            'https://app.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-production-test-token'], 200),
        ]);

        $this->createBooking();

        Http::assertSent(function ($request): bool {
            $data = $request->data();

            return $request->url() === 'https://app.midtrans.com/snap/v1/transactions'
                && $data['enabled_payments'] === ['qris'];
        });
    }

    public function test_valid_settlement_webhook_marks_booking_paid_and_is_idempotent(): void
    {
        $booking = $this->createBooking();
        $payload = $this->signedPayload($booking, [
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'transaction_id' => 'midtrans-transaction-123',
        ]);

        $this->postJson('/api/midtrans/webhook', $payload)
            ->assertOk()
            ->assertJson(['message' => 'paid']);

        $booking->refresh();
        $this->assertSame(BookingStatus::Dikonfirmasi, $booking->status);
        $this->assertSame(PaymentStatus::Lunas, $booking->payment_status);
        $this->assertSame(55000, $booking->paid_amount);
        $this->assertSame(0, $booking->remaining_amount);
        $this->assertSame('qris', $booking->payment_type);
        $this->assertSame('midtrans-transaction-123', $booking->midtrans_transaction_id);
        $this->assertNotNull($booking->paid_at);
        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'provider' => 'midtrans',
            'provider_order_id' => $booking->order_id,
            'provider_transaction_id' => 'midtrans-transaction-123',
            'status' => 'paid',
            'channel' => 'qris',
        ]);

        $this->postJson('/api/midtrans/webhook', $payload)
            ->assertOk()
            ->assertJson(['message' => 'already_paid']);
        $this->assertSame(1, PaymentTransaction::query()->where('booking_id', $booking->id)->count());
    }

    public function test_invalid_webhook_signature_is_rejected(): void
    {
        $booking = $this->createBooking();
        $payload = $this->signedPayload($booking);
        $payload['signature_key'] = str_repeat('0', 128);

        $this->postJson('/api/midtrans/webhook', $payload)
            ->assertForbidden();

        $this->assertSame(BookingStatus::MenungguPembayaran, $booking->fresh()->status);
    }

    public function test_settlement_with_a_mismatched_gross_amount_is_rejected(): void
    {
        $booking = $this->createBooking();
        $payload = $this->signedPayload($booking, [
            'gross_amount' => '55000.49',
            'transaction_status' => 'settlement',
        ]);

        $this->postJson('/api/midtrans/webhook', $payload)
            ->assertUnprocessable()
            ->assertJson(['message' => 'Nominal transaksi Midtrans tidak sesuai dengan total booking.']);

        $this->assertSame(BookingStatus::MenungguPembayaran, $booking->fresh()->status);
        $this->assertSame(PaymentStatus::BelumBayar, $booking->fresh()->payment_status);
        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'status' => 'pending',
        ]);
    }

    public function test_customer_cancellation_cannot_overwrite_a_settled_webhook(): void
    {
        $booking = $this->createBooking();
        $payload = $this->signedPayload($booking, ['transaction_status' => 'settlement']);

        $this->postJson('/api/midtrans/webhook', $payload)
            ->assertOk()
            ->assertJson(['message' => 'paid']);

        try {
            app(BookingService::class)->cancelBooking($booking);
            $this->fail('Booking yang sudah lunas seharusnya tidak dapat dibatalkan sebagai hold pembayaran.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('booking', $exception->errors());
        }

        $this->assertSame(BookingStatus::Dikonfirmasi, $booking->fresh()->status);
        $this->assertSame(PaymentStatus::Lunas, $booking->fresh()->payment_status);
    }

    public function test_expired_webhook_releases_the_slot(): void
    {
        $booking = $this->createBooking();
        $payload = $this->signedPayload($booking, ['transaction_status' => 'expire']);

        $this->postJson('/api/midtrans/webhook', $payload)
            ->assertOk()
            ->assertJson(['message' => 'expire']);

        $this->assertSame(BookingStatus::Dibatalkan, $booking->fresh()->status);
        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $booking->id,
            'provider_order_id' => $booking->order_id,
            'status' => 'expired',
        ]);
    }

    private function createBooking(): Booking
    {
        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'phone' => '081234567890',
        ]);
        $court = Court::query()->create([
            'name' => 'Lapangan Merah',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);

        return app(BookingService::class)->createOnlineBooking(
            $customer,
            $court->id,
            Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d'),
            10,
            11,
        );
    }

    /** @param array<string, string> $overrides
     * @return array<string, string>
     */
    private function signedPayload(Booking $booking, array $overrides = []): array
    {
        $payload = [
            'order_id' => $booking->order_id,
            'status_code' => '200',
            'gross_amount' => number_format((int) $booking->total_price, 2, '.', ''),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'transaction_id' => 'midtrans-transaction-123',
            ...$overrides,
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].self::SERVER_KEY,
        );

        return $payload;
    }
}
