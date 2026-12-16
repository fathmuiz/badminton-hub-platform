<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Services\BookingService;
use App\Services\GorService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    use SharesGorViewData;

    public function index(BookingService $bookingService): View
    {
        $bookingService->expirePaymentHolds();
        $bookingService->syncCompletedBookings();

        $data = $this->baseViewData();
        $today = $data['todayDate'];

        $data['courts'] = Court::query()
            ->whereIn('name', Court::ALLOWED_NAMES)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (Court $c): array => $c->toFrontendArray())
            ->all();

        $data['currentHour'] = Carbon::now('Asia/Jakarta')->hour;
        $data['bookings'] = $bookingService->getSlotLockingBookingsFrom($today)
            ->map(fn (Booking $b): array => $b->toFrontendArray())
            ->all();

        return view('pages.customer.booking', $data);
    }

    public function store(Request $request, BookingService $bookingService): RedirectResponse
    {
        $todayJakarta = Carbon::now('Asia/Jakarta')->format('Y-m-d');

        $validated = $request->validate([
            'court_id' => ['required', 'integer', Rule::exists('courts', 'id')->where('is_active', true)->whereIn('name', Court::ALLOWED_NAMES)],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$todayJakarta],
            'start_hour' => ['required', 'integer', 'min:'.GorService::OPENING_HOUR, 'max:'.GorService::LAST_START_HOUR],
            'end_hour' => ['required', 'integer', 'min:'.(GorService::OPENING_HOUR + 1), 'max:'.GorService::CLOSING_HOUR, 'gt:start_hour'],
        ], [
            'court_id.required' => 'Lapangan wajib dipilih.',
            'court_id.exists' => 'Lapangan tidak ditemukan.',
            'date.required' => 'Tanggal bermain wajib dipilih.',
            'date.after_or_equal' => 'Tanggal bermain tidak boleh sebelum hari ini.',
            'start_hour.required' => 'Jam mulai wajib dipilih.',
            'end_hour.gt' => 'Jam selesai harus setelah jam mulai.',
        ]);

        $booking = $bookingService->createOnlineBooking(
            user: $request->user(),
            courtId: (int) $validated['court_id'],
            date: $validated['date'],
            startHour: (int) $validated['start_hour'],
            endHour: (int) $validated['end_hour'],
        );

        return redirect()->route('customer.payment', ['bookingPublicId' => $booking->public_id]);
    }
}
