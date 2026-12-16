<?php

namespace App\Http\Controllers\Customer;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Services\BookingService;
use App\Services\MidtransPaymentConfirmationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

class PaymentController extends Controller
{
    use SharesGorViewData;

    public function regenerate(Request $request, string $bookingPublicId, BookingService $bookingService): JsonResponse
    {
        $booking = $request->user()->bookings()
            ->where('public_id', $bookingPublicId)
            ->firstOrFail();
        $booking = $bookingService->regenerateSnapToken($booking);

        return response()->json([
            'orderId' => $booking->order_id,
            'snapToken' => $booking->snap_token,
        ]);
    }

    public function verify(Request $request, string $bookingPublicId, MidtransPaymentConfirmationService $paymentConfirmationService): JsonResponse
    {
        $booking = $request->user()->bookings()
            ->where('public_id', $bookingPublicId)
            ->firstOrFail();
        $verificationError = null;

        try {
            $paymentConfirmationService->verify($booking);
        } catch (RuntimeException $exception) {
            Log::warning('Verifikasi status pembayaran Midtrans gagal.', [
                'booking_id' => $booking->id,
                'exception' => $exception->getMessage(),
            ]);
            $verificationError = 'Sistem belum dapat menghubungi Midtrans. Status pembayaran akan diperiksa kembali otomatis.';
        }

        $booking->refresh();
        $isPaid = $booking->payment_status === PaymentStatus::Lunas;
        $bookingStatus = $booking->status instanceof BookingStatus ? $booking->status->value : (string) $booking->status;
        $paymentStatus = $booking->payment_status instanceof PaymentStatus ? $booking->payment_status->value : (string) $booking->payment_status;

        return response()->json([
            'paid' => $isPaid,
            'status' => $bookingStatus,
            'payment_status' => $paymentStatus,
            'redirect_url' => $isPaid ? route('customer.history.detail', ['bookingPublicId' => $booking->public_id]) : null,
            'message' => $isPaid
                ? 'Pembayaran berhasil. Booking Anda sudah lunas.'
                : ($verificationError ?? ($bookingStatus === BookingStatus::MenungguPembayaran->value
                    ? 'Pembayaran belum terkonfirmasi. Sistem akan memeriksa kembali secara otomatis.'
                    : 'Booking sudah tidak menunggu pembayaran. Silakan lihat detail booking.')),
        ], $verificationError && ! $isPaid ? 503 : 200);
    }

    public function simulateSandbox(
        Request $request,
        string $bookingPublicId,
        MidtransPaymentConfirmationService $paymentConfirmationService,
    ): RedirectResponse {
        abort_if((bool) config('midtrans.is_production'), 404);

        $booking = $request->user()->bookings()
            ->where('public_id', $bookingPublicId)
            ->firstOrFail();

        if ($booking->payment_status === PaymentStatus::Lunas) {
            return redirect()->route('customer.history.detail', ['bookingPublicId' => $booking->public_id]);
        }

        abort_unless(
            $booking->status === BookingStatus::MenungguPembayaran
                && $booking->payment_status === PaymentStatus::BelumBayar,
            403,
        );

        $result = $paymentConfirmationService->simulateSandboxPayment($booking);

        abort_unless(in_array($result, ['paid', 'already_paid'], true), 403);

        return redirect()->route('customer.history.detail', ['bookingPublicId' => $booking->public_id]);
    }

    public function show(
        Request $request,
        string $bookingPublicId,
        BookingService $bookingService,
        MidtransPaymentConfirmationService $paymentConfirmationService,
    ): View|RedirectResponse {
        $booking = $request->user()->bookings()
            ->where('public_id', $bookingPublicId)
            ->firstOrFail();

        if ($booking && $booking->status === BookingStatus::MenungguPembayaran && $booking->payment_status !== PaymentStatus::Lunas) {
            try {
                $paymentConfirmationService->verify($booking);
            } catch (RuntimeException $exception) {
                Log::warning('Verifikasi awal halaman pembayaran Midtrans gagal.', [
                    'booking_id' => $booking->id,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        $bookingService->expirePaymentHolds();
        $booking = $request->user()->bookings()
            ->where('public_id', $bookingPublicId)
            ->firstOrFail();

        if ($booking?->payment_status === PaymentStatus::Lunas) {
            return redirect()->route('customer.history.detail', ['bookingPublicId' => $booking->public_id]);
        }

        $data = $this->baseViewData();

        $data['booking'] = $booking ? [
            ...$booking->toFrontendArray(),
            'snapToken' => $booking->snap_token,
            'holdExpiresAtCarbon' => $booking->expires_at,
        ] : null;

        return view('pages.customer.payment', $data);
    }
}
