<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\PaymentTransaction;
use Carbon\Carbon;

class BookingAnalyticsService
{
    /**
     * Build dashboard KPI summary from actual database records.
     *
     * @return array{todayBookingCount: int, pendingVerificationCount: int, monthlyRevenue: int, occupancyPct: int}
     */
    public function dashboardSummary(?string $todayDate = null): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $todayDate ?? $now->format('Y-m-d');
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $todayBookings = Booking::query()
            ->whereDate('date', $today)
            ->get();

        $pendingVerificationCount = Booking::query()
            ->where('status', BookingStatus::MenungguVerifikasi->value)
            ->count();

        $monthlyRevenue = (int) PaymentTransaction::query()
            ->whereIn('status', PaymentTransaction::SETTLED_STATUSES)
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount');

        $activeCourtCount = max(1, Court::query()->where('is_active', true)->count());
        $totalSlotsToday = $activeCourtCount * count(GorService::timeSlots());

        $bookedHoursToday = $todayBookings
            ->where('status', '!=', BookingStatus::Dibatalkan)
            ->sum(fn (Booking $booking): int => max(1, (int) $booking->end_hour - (int) $booking->start_hour));

        $occupancyPct = min(100, (int) round(($bookedHoursToday / max(1, $totalSlotsToday)) * 100));

        return [
            'todayBookingCount' => $todayBookings->where('status', '!=', BookingStatus::Dibatalkan)->count(),
            'pendingVerificationCount' => $pendingVerificationCount,
            'monthlyRevenue' => $monthlyRevenue,
            'occupancyPct' => $occupancyPct,
        ];
    }

    /**
     * Build Chart.js analytics from database bookings.
     *
     * @return array{
     *     hourly: array<int, array{hour: int, label: string, occupancy: int, revenue: int, sessions: int}>,
     *     daily: array<int, array{label: string, occupancy: int, revenue: int}>,
     *     monthly: array<int, array{label: string, occupancy: int, revenue: int}>
     * }
     */
    public function analyticsData(): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $activeCourtCount = max(1, Court::query()->where('is_active', true)->count());
        $slotsPerCourtPerDay = count(GorService::timeSlots());

        $windowStart = $now->copy()->subDays(29)->startOfDay();
        $windowEnd = $now->copy()->endOfDay();
        $windowDays = (int) $windowStart->diffInDays($windowEnd) + 1;

        $recentBookings = Booking::query()
            ->whereBetween('date', [$windowStart->toDateString(), $windowEnd->toDateString()])
            ->where('status', '!=', BookingStatus::Dibatalkan->value)
            ->get();

        $recentPayments = PaymentTransaction::query()
            ->whereIn('status', PaymentTransaction::SETTLED_STATUSES)
            ->whereBetween('paid_at', [$windowStart, $windowEnd])
            ->get();

        $hourly = [];
        foreach (GorService::timeSlots() as $hour) {
            $sessions = 0;

            foreach ($recentBookings as $booking) {
                if ($hour >= $booking->start_hour && $hour < $booking->end_hour) {
                    $sessions++;
                }
            }

            $revenue = (int) $recentPayments
                ->filter(fn (PaymentTransaction $transaction): bool => $transaction->paid_at?->timezone('Asia/Jakarta')->hour === $hour)
                ->sum('amount');

            $capacity = $activeCourtCount * $windowDays;
            $occupancy = min(100, (int) round(($sessions / max(1, $capacity)) * 100));

            $hourly[] = [
                'hour' => $hour,
                'label' => GorService::formatTime($hour),
                'occupancy' => $occupancy,
                'revenue' => $revenue,
                'sessions' => $sessions,
            ];
        }

        $daily = [];
        $dayCapacity = $activeCourtCount * $slotsPerCourtPerDay;
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dayStr = $day->format('Y-m-d');
            $dayBookings = $recentBookings->filter(fn (Booking $booking): bool => $booking->date->format('Y-m-d') === $dayStr);

            $bookedHours = $dayBookings->sum(fn (Booking $booking): int => max(1, $booking->end_hour - $booking->start_hour));
            $dayRevenue = (int) $recentPayments
                ->filter(fn (PaymentTransaction $transaction): bool => $transaction->paid_at?->timezone('Asia/Jakarta')->toDateString() === $dayStr)
                ->sum('amount');

            $daily[] = [
                'label' => $day->locale('id')->translatedFormat('D'),
                'occupancy' => min(100, (int) round(($bookedHours / max(1, $dayCapacity)) * 100)),
                'revenue' => $dayRevenue,
            ];
        }

        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $now->copy()->subMonths($i);
            $monthStart = $month->copy()->startOfMonth();
            $monthEnd = $month->copy()->endOfMonth();
            $daysInMonth = $month->daysInMonth;
            $monthCapacity = $activeCourtCount * $slotsPerCourtPerDay * $daysInMonth;

            $monthBookings = Booking::query()
                ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->where('status', '!=', BookingStatus::Dibatalkan->value)
                ->get();

            $bookedHours = $monthBookings->sum(fn (Booking $booking): int => max(1, $booking->end_hour - $booking->start_hour));
            $monthRevenue = (int) PaymentTransaction::query()
                ->whereIn('status', PaymentTransaction::SETTLED_STATUSES)
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->sum('amount');

            $monthly[] = [
                'label' => $month->locale('id')->translatedFormat('M'),
                'occupancy' => min(100, (int) round(($bookedHours / max(1, $monthCapacity)) * 100)),
                'revenue' => $monthRevenue,
            ];
        }

        return [
            'hourly' => $hourly,
            'daily' => $daily,
            'monthly' => $monthly,
        ];
    }
}
