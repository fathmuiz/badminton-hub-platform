<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\PaymentTransaction;
use App\Services\GorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    use SharesGorViewData;

    public function index(): View
    {
        $data = $this->baseViewData();
        $data['courts'] = Court::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Court $court): array => $court->toFrontendArray())
            ->all();
        $data['bookings'] = Booking::query()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Booking $booking): array => $booking->toFrontendArray())
            ->all();
        $data['paymentTransactions'] = $this->mapPaymentTransactions(
            PaymentTransaction::query()
                ->with('booking')
                ->whereIn('status', PaymentTransaction::SETTLED_STATUSES)
                ->whereNotNull('paid_at')
                ->orderByDesc('paid_at')
                ->get(),
        );

        return view('pages.admin.reports', $data);
    }

    public function print(Request $request): View
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:daily,monthly,range'],
            'date' => ['required_if:mode,daily', 'date_format:Y-m-d'],
            'month' => ['required_if:mode,monthly', 'date_format:Y-m'],
            'from' => ['required_if:mode,range', 'date_format:Y-m-d'],
            'to' => ['required_if:mode,range', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:menunggu_pembayaran,menunggu_verifikasi,dikonfirmasi,selesai,dibatalkan'],
        ]);

        [$periodStart, $periodEnd, $periodLabel] = $this->periodFor($validated);
        $paymentQuery = PaymentTransaction::query()
            ->with('booking')
            ->whereIn('status', PaymentTransaction::SETTLED_STATUSES)
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$periodStart, $periodEnd])
            ->orderBy('paid_at')
            ->orderBy('id');

        if (! empty($validated['status'])) {
            $paymentQuery->whereHas('booking', fn ($query) => $query->where('status', $validated['status']));
        }

        $transactions = $this->mapPaymentTransactions($paymentQuery->get());
        $daysInPeriod = $periodStart->copy()->startOfDay()->diffInDays($periodEnd->copy()->startOfDay()) + 1;
        $capacityHoursPerCourt = $daysInPeriod * (GorService::CLOSING_HOUR - GorService::OPENING_HOUR);
        $occupiedStatuses = [
            BookingStatus::MenungguVerifikasi->value,
            BookingStatus::Dikonfirmasi->value,
            BookingStatus::Selesai->value,
        ];

        if (! empty($validated['status'])) {
            $occupiedStatuses = in_array($validated['status'], $occupiedStatuses, true)
                ? [$validated['status']]
                : [];
        }

        $occupiedHoursByCourt = [];
        if ($occupiedStatuses !== []) {
            Booking::query()
                ->whereBetween('date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                ->whereIn('status', $occupiedStatuses)
                ->get(['court_id', 'start_hour', 'end_hour'])
                ->each(function (Booking $booking) use (&$occupiedHoursByCourt): void {
                    $occupiedHoursByCourt[$booking->court_id] = ($occupiedHoursByCourt[$booking->court_id] ?? 0)
                        + max(0, (int) $booking->end_hour - (int) $booking->start_hour);
                });
        }

        $occupancy = Court::withTrashed()
            ->orderBy('id')
            ->get()
            ->map(function (Court $court) use ($occupiedHoursByCourt, $capacityHoursPerCourt): array {
                $occupiedHours = (int) ($occupiedHoursByCourt[$court->id] ?? 0);

                return [
                    'name' => $court->name,
                    'occupiedHours' => $occupiedHours,
                    'capacityHours' => $capacityHoursPerCourt,
                    'percentage' => $capacityHoursPerCourt > 0
                        ? round(($occupiedHours / $capacityHoursPerCourt) * 100, 1)
                        : 0,
                ];
            })
            ->all();

        $gor = GorService::gorInfo();

        return view('pages.print.report', [
            'gor' => $gor,
            'periodLabel' => $periodLabel,
            'generatedAt' => Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i').' WIB',
            'totalPaidRevenue' => array_sum(array_column($transactions, 'amount')),
            'transactionCount' => count($transactions),
            'transactions' => $transactions,
            'occupancy' => $occupancy,
            'occupancyNote' => 'Menghitung booking menunggu verifikasi, dikonfirmasi, dan selesai; tidak termasuk booking dibatalkan atau belum membayar.',
        ]);
    }

    /**
     * @param  Collection<int, PaymentTransaction>  $transactions
     * @return array<int, array<string, int|string|null>>
     */
    private function mapPaymentTransactions(Collection $transactions): array
    {
        return $transactions
            ->map(function (PaymentTransaction $transaction): array {
                $booking = $transaction->booking;

                return [
                    'id' => $transaction->id,
                    'bookingCode' => $booking?->code ?? '-',
                    'customerName' => $booking?->customer_name ?? '-',
                    'customerEmail' => $booking?->customer_email ?? '-',
                    'courtName' => $booking?->court_name ?? '-',
                    'bookingDate' => $booking?->date?->format('Y-m-d'),
                    'startHour' => (int) ($booking?->start_hour ?? 0),
                    'endHour' => (int) ($booking?->end_hour ?? 0),
                    'amount' => (int) $transaction->amount,
                    'purpose' => $transaction->purpose,
                    'channel' => $transaction->channel,
                    'bookingStatus' => $booking?->status?->value ?? (string) ($booking?->status ?? ''),
                    'paidAt' => $transaction->paid_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                    'paidDate' => $transaction->paid_at?->timezone('Asia/Jakarta')->format('Y-m-d'),
                ];
            })
            ->all();
    }

    /**
     * @param  array<string, string>  $validated
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function periodFor(array $validated): array
    {
        $timezone = 'Asia/Jakarta';

        if ($validated['mode'] === 'daily') {
            $start = Carbon::createFromFormat('!Y-m-d', $validated['date'], $timezone);
            $end = $start->copy()->endOfDay();
            $label = $start->locale('id')->translatedFormat('l, d F Y');

            return [$start, $end, $label];
        }

        if ($validated['mode'] === 'monthly') {
            $start = Carbon::createFromFormat('!Y-m-d', $validated['month'].'-01', $timezone);
            $end = $start->copy()->endOfMonth()->endOfDay();
            $label = $start->locale('id')->translatedFormat('F Y');

            return [$start, $end, $label];
        }

        $start = Carbon::createFromFormat('!Y-m-d', $validated['from'], $timezone);
        $end = Carbon::createFromFormat('!Y-m-d', $validated['to'], $timezone)->endOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'to' => 'Tanggal akhir laporan harus sama atau setelah tanggal awal.',
            ]);
        }

        $label = $start->locale('id')->translatedFormat('d F Y').' – '.$end->locale('id')->translatedFormat('d F Y');

        return [$start, $end, $label];
    }
}
