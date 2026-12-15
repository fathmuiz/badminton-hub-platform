<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    use SharesGorViewData;

    public function regenerate(Request $request, int $bookingId, BookingService $bookingService): JsonResponse
    {
        $booking = Booking::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($bookingId);
        $booking = $bookingService->regenerateSnapToken($booking);

        return response()->json([
            'orderId' => $booking->order_id,
            'snapToken' => $booking->snap_token,
        ]);
    }

    public function show(Request $request, int $bookingId, BookingService $bookingService): View
    {
        $bookingService->expirePaymentHolds();

        $data = $this->baseViewData();
        $booking = Booking::query()
            ->where('user_id', $request->user()->id)
            ->find($bookingId);

        $data['booking'] = $booking ? [
            ...$booking->toFrontendArray(),
            'snapToken' => $booking->snap_token,
            'holdExpiresAtCarbon' => $booking->expires_at,
        ] : null;

        return view('pages.customer.payment', $data);
    }
}
