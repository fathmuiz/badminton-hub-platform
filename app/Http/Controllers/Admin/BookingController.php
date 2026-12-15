<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    use SharesGorViewData;

    public function index(BookingService $bookingService): View
    {
        $bookingService->expirePaymentHolds();
        $bookingService->syncCompletedBookings();

        $data = $this->baseViewData();
        $data['bookings'] = Booking::query()
            ->with(['paymentTransactions' => fn ($query) => $query->orderByDesc('id')])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Booking $booking): array => [
                ...$booking->toFrontendArray(),
                'paymentMethod' => $booking->paymentTransactions->first()?->channel,
            ])
            ->all();

        return view('pages.admin.bookings', $data);
    }

    public function receipt(Booking $booking): View
    {
        $booking->load('paymentTransactions');

        return view('pages.print.booking-receipt', ['booking' => $booking]);
    }

    public function verify(Request $request, Booking $booking, BookingService $bookingService): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $bookingService->verifyBooking(
            booking: $booking,
            admin: $request->user(),
            action: $validated['action'],
            notes: $validated['admin_notes'] ?? null,
        );

        return response()->json([
            'message' => $validated['action'] === 'approve'
                ? 'Booking berhasil dikonfirmasi.'
                : 'Booking ditolak dan dibatalkan.',
            'booking' => $updated->toFrontendArray(),
            'pendingCount' => Booking::query()->where('status', BookingStatus::MenungguVerifikasi->value)->count(),
        ]);
    }

    public function complete(Booking $booking, BookingService $bookingService): JsonResponse
    {
        $updated = $bookingService->markCompleted($booking);

        return response()->json([
            'message' => 'Booking ditandai selesai.',
            'booking' => $updated->toFrontendArray(),
            'pendingCount' => Booking::query()->where('status', BookingStatus::MenungguVerifikasi->value)->count(),
        ]);
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookingService): JsonResponse
    {
        $updated = $bookingService->cancelBookingByAdmin($booking, $request->user());

        return response()->json([
            'message' => 'Booking dibatalkan / ditandai No-Show.',
            'booking' => $updated->toFrontendArray(),
            'pendingCount' => Booking::query()->where('status', BookingStatus::MenungguVerifikasi->value)->count(),
        ]);
    }
}
