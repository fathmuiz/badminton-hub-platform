<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingAnalyticsService;
use App\Services\BookingService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use SharesGorViewData;

    public function index(BookingAnalyticsService $analyticsService, BookingService $bookingService): View
    {
        $bookingService->expirePaymentHolds();
        $bookingService->syncCompletedBookings();

        $data = $this->baseViewData();

        $currentHour = now('Asia/Jakarta')->hour;
        $data['currentHour'] = $currentHour;
        $data['todayScheduleBookings'] = Booking::query()
            ->whereDate('date', $data['todayDate'])
            ->where('status', BookingStatus::Dikonfirmasi->value)
            ->where('payment_status', PaymentStatus::Lunas->value)
            ->where('end_hour', '>', $currentHour)
            ->orderBy('start_hour')
            ->orderBy('id')
            ->get(['customer_name', 'court_name', 'start_hour', 'end_hour']);

        $data['pendingVerificationBookings'] = Booking::query()
            ->where('status', BookingStatus::MenungguVerifikasi->value)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get(['customer_name', 'court_name', 'start_hour', 'end_hour', 'payment_status', 'paid_amount', 'total_price'])
            ->map(fn (Booking $booking): array => [
                'customerName' => $booking->customer_name,
                'courtName' => $booking->court_name,
                'startHour' => (int) $booking->start_hour,
                'endHour' => (int) $booking->end_hour,
                'paymentStatus' => $booking->payment_status->value,
                'paidAmount' => (int) $booking->paid_amount,
                'totalPrice' => (int) $booking->total_price,
            ])
            ->all();

        $data['recentBookings'] = Booking::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get(['code', 'customer_name', 'court_name', 'date', 'start_hour', 'end_hour', 'total_price', 'payment_status', 'status'])
            ->map(fn (Booking $booking): array => [
                'code' => $booking->code,
                'customerName' => $booking->customer_name,
                'courtName' => $booking->court_name,
                'date' => $booking->date->format('Y-m-d'),
                'startHour' => (int) $booking->start_hour,
                'endHour' => (int) $booking->end_hour,
                'totalPrice' => (int) $booking->total_price,
                'paymentStatus' => $booking->payment_status->value,
                'status' => $booking->status->value,
            ])
            ->all();

        $data['analytics'] = $analyticsService->analyticsData();
        $data['summary'] = $analyticsService->dashboardSummary($data['todayDate']);

        return view('pages.admin.dashboard', $data);
    }

    public function profile(): View
    {
        return view('pages.admin.profile', $this->baseViewData());
    }
}
