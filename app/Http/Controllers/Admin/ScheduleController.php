<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Services\BookingService;
use App\Services\GorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    use SharesGorViewData;

    public function index(BookingService $bookingService): View
    {
        $bookingService->expirePaymentHolds();
        $bookingService->syncCompletedBookings();

        $data = $this->baseViewData();
        $data['courts'] = Court::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Court $c): array => $c->toFrontendArray())
            ->all();

        $data['bookings'] = Booking::query()
            ->where('status', '!=', BookingStatus::Dibatalkan->value)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Booking $b): array => $b->toFrontendArray())
            ->all();

        return view('pages.admin.schedule', $data);
    }

    public function storeOffline(Request $request, BookingService $bookingService): JsonResponse
    {
        $validated = $request->validate([
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_hour' => ['required', 'integer', 'min:'.GorService::OPENING_HOUR, 'max:'.GorService::LAST_START_HOUR],
            'end_hour' => ['required', 'integer', 'min:'.(GorService::OPENING_HOUR + 1), 'max:'.GorService::CLOSING_HOUR, 'gt:start_hour'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'min:6', 'max:30'],
            'payment_type' => ['required', 'in:belum_bayar,lunas'],
        ]);

        $booking = $bookingService->createOfflineBooking(
            courtId: (int) $validated['court_id'],
            date: $validated['date'],
            startHour: (int) $validated['start_hour'],
            endHour: (int) $validated['end_hour'],
            customerName: $validated['customer_name'],
            customerPhone: $validated['customer_phone'],
            paymentType: $validated['payment_type'],
            admin: $request->user(),
        );

        return response()->json([
            'message' => "Booking offline {$booking->code} untuk {$booking->customer_name} berhasil ditambahkan ke jadwal.",
            'booking' => $booking->toFrontendArray(),
        ], 201);
    }
}
