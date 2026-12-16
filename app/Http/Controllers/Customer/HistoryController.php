<?php

namespace App\Http\Controllers\Customer;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    use SharesGorViewData;

    public function index(Request $request, BookingService $bookingService): View
    {
        $bookingService->expirePaymentHolds();
        $bookingService->syncCompletedBookings();

        $data = $this->baseViewData();
        $data['myBookings'] = Booking::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Booking $booking): array => [
                ...$booking->toFrontendArray(),
                'holdExpiresAtCarbon' => $booking->expires_at,
            ])
            ->all();

        return view('pages.customer.history', $data);
    }

    public function show(Request $request, string $bookingPublicId, BookingService $bookingService): View
    {
        $bookingService->expirePaymentHolds();
        $bookingService->syncCompletedBookings();

        $data = $this->baseViewData();
        $booking = $request->user()->bookings()
            ->where('public_id', $bookingPublicId)
            ->firstOrFail();

        $data['booking'] = [
            ...$booking->toFrontendArray(),
            'holdExpiresAtCarbon' => $booking->expires_at,
        ];

        return view('pages.customer.booking-detail', $data);
    }

    public function status(Request $request, string $bookingPublicId, BookingService $bookingService): JsonResponse
    {
        $bookingService->expirePaymentHolds();

        $booking = $request->user()->bookings()
            ->where('public_id', $bookingPublicId)
            ->firstOrFail();

        return response()->json([
            'status' => $booking->status instanceof BookingStatus ? $booking->status->value : (string) $booking->status,
            'payment_status' => $booking->payment_status instanceof PaymentStatus ? $booking->payment_status->value : (string) $booking->payment_status,
        ]);
    }

    public function receipt(Request $request, string $bookingPublicId): View
    {
        $booking = $request->user()->bookings()
            ->with('paymentTransactions')
            ->where('public_id', $bookingPublicId)
            ->firstOrFail();

        return view('pages.print.booking-receipt', ['booking' => $booking]);
    }

    public function cancel(Request $request, string $bookingPublicId, BookingService $bookingService): RedirectResponse
    {
        $booking = $request->user()->bookings()
            ->where('public_id', $bookingPublicId)
            ->firstOrFail();

        $bookingService->cancelBooking($booking);

        return redirect()
            ->route('customer.history')
            ->with('success_message', 'Booking berhasil dibatalkan.');
    }
}
