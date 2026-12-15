<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use SharesGorViewData;

    public function index(Request $request, BookingService $bookingService): View
    {
        $bookingService->expirePaymentHolds();
        $bookingService->syncCompletedBookings();

        $data = $this->baseViewData();
        $user = $request->user();

        $data['myBookings'] = Booking::query()
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Booking $b): array => $b->toFrontendArray())
            ->all();

        return view('pages.customer.dashboard', $data);
    }

    public function profile(): View
    {
        return view('pages.customer.profile', $this->baseViewData());
    }
}
