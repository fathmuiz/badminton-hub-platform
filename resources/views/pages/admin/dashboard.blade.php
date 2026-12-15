@extends('layouts.admin')

@section('title', 'Dashboard Operasional — Hall GOR Badminton Lebah')

@section('content')
@php
    $pendingVerification = collect($pendingVerificationBookings);
    $recentBookings = collect($recentBookings);
    $pendingVerificationCount = (int) ($pendingVerificationCount ?? 0);
    $todayBookingCount = (int) ($summary['todayBookingCount'] ?? 0);
    $monthlyRevenue = (int) ($summary['monthlyRevenue'] ?? 0);
    $occupancyPct = (int) ($summary['occupancyPct'] ?? 0);
@endphp

<div x-data="adminDashboardChart({ analytics: @js($analytics) })" x-init="initChart()">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div>
            <h1 style="font-weight: 800; font-size: 1.65rem;" class="text-[#101D16] tracking-tight">Dashboard Operasional</h1>
            <p class="text-[#526158] text-sm">Ringkasan aktivitas, okupansi, dan pendapatan Hall GOR Badminton Lebah.</p>
        </div>
        <div class="inline-flex items-center gap-2 bg-white border border-[#DCE1DB] px-3 py-1.5 rounded-[3px] text-xs text-[#526158]">
            <span class="w-2 h-2 rounded-full bg-[#16803C]"></span>
            <span>{{ \App\Services\GorService::formatDateIndo($todayDate) }}</span>
        </div>
    </div>

    {{-- 4 Kartu KPI --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="w-9 h-9 rounded-[2px] flex items-center justify-center bg-[#EEF1EC]">
                    <x-icon name="calendar" class="w-5 h-5 text-[#0B2B1A]" />
                </div>
                <span class="text-[11px] text-[#526158] uppercase tracking-wider" style="font-weight: 600;">Hari Ini</span>
            </div>
            <p style="font-weight: 800; font-size: 1.75rem;" class="text-[#101D16] mb-1 tabular-nums">{{ $todayBookingCount }}</p>
            <p class="text-[#526158] text-xs uppercase tracking-wider" style="font-weight: 600;">Booking Hari Ini</p>
        </div>

        <div class="bg-white border rounded-[3px] p-5 {{ $pendingVerificationCount > 0 ? 'border-[#D9A736] border-l-4 border-l-[#D9A736]' : 'border-[#DCE1DB]' }}">
            <div class="flex items-center justify-between mb-3">
                <div class="w-9 h-9 rounded-[2px] flex items-center justify-center bg-[#FEF6E0]">
                    <x-icon name="credit-card" class="w-5 h-5 text-[#9A6E12]" />
                </div>
                @if($pendingVerificationCount > 0)
                    <span class="text-[11px] uppercase tracking-wider px-2 py-0.5 bg-[#FEF6E0] border border-[#E8C872] text-[#9A6E12] rounded-[2px]" style="font-weight: 700;">Perlu Aksi</span>
                @endif
            </div>
            <p style="font-weight: 800; font-size: 1.75rem;" class="text-[#101D16] mb-1 tabular-nums">{{ $pendingVerificationCount }}</p>
            <p class="text-[#526158] text-xs uppercase tracking-wider" style="font-weight: 600;">Menunggu Verifikasi</p>
        </div>

        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="w-9 h-9 rounded-[2px] flex items-center justify-center bg-[#E7F3EC]">
                    <x-icon name="trending-up" class="w-5 h-5 text-[#114A2B]" />
                </div>
                <span class="text-[11px] text-[#114A2B] uppercase tracking-wider" style="font-weight: 700;">Uang Masuk</span>
            </div>
            <p style="font-weight: 800; font-size: 1.25rem;" class="text-[#101D16] mb-1 tabular-nums">{{ \App\Services\GorService::formatCurrency($monthlyRevenue) }}</p>
            <p class="text-[#526158] text-xs uppercase tracking-wider" style="font-weight: 600;">Pendapatan Bulan Ini</p>
        </div>

        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="w-9 h-9 rounded-[2px] flex items-center justify-center bg-[#EBF3F8]">
                    <x-icon name="bar-chart-3" class="w-5 h-5 text-[#1D5477]" />
                </div>
                <span class="text-[11px] text-[#114A2B] bg-[#E7F3EC] border border-[#B4D8C1] px-1.5 py-0.5 rounded-[2px]" style="font-weight: 700;">+6%</span>
            </div>
            <p style="font-weight: 800; font-size: 1.75rem;" class="text-[#101D16] mb-1 tabular-nums">{{ $occupancyPct }}%</p>
            <p class="text-[#526158] text-xs uppercase tracking-wider" style="font-weight: 600;">Tingkat Okupansi</p>
        </div>
    </div>

    {{-- Chart Okupansi & Pendapatan + Panel Perlu Verifikasi --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
        {{-- Chart.js dengan Switcher Per Jam / Harian / Bulanan --}}
        <div class="lg:col-span-2 bg-white border border-[#DCE1DB] rounded-[3px] p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
                <div>
                    <h2 style="font-weight: 800;" class="text-[#101D16] text-xs uppercase tracking-wider">Grafik Okupansi &amp; Pendapatan</h2>
                    <p class="text-xs text-[#526158] mt-0.5" x-text="subtitleText()"></p>
                </div>
                <div class="inline-flex border border-[#CFD6CE] bg-[#F6F5F0] rounded-[3px] p-0.5 self-start">
                    <button type="button" @click="setMode('hourly')"
                            :class="mode === 'hourly' ? 'bg-[#0B2B1A] text-[#F6EBD0]' : 'text-[#526158] hover:text-[#101D16]'"
                            class="px-3 py-1.5 rounded-[2px] text-xs transition-colors" style="font-weight: 700;">
                        Per Jam (07–22)
                    </button>
                    <button type="button" @click="setMode('daily')"
                            :class="mode === 'daily' ? 'bg-[#0B2B1A] text-[#F6EBD0]' : 'text-[#526158] hover:text-[#101D16]'"
                            class="px-3 py-1.5 rounded-[2px] text-xs transition-colors" style="font-weight: 700;">
                        Harian
                    </button>
                    <button type="button" @click="setMode('monthly')"
                            :class="mode === 'monthly' ? 'bg-[#0B2B1A] text-[#F6EBD0]' : 'text-[#526158] hover:text-[#101D16]'"
                            class="px-3 py-1.5 rounded-[2px] text-xs transition-colors" style="font-weight: 700;">
                        Bulanan
                    </button>
                </div>
            </div>

            <div class="relative h-64">
                <canvas x-ref="occupancyChart"></canvas>
            </div>
        </div>

        {{-- Perlu Verifikasi --}}
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-5 flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <h2 style="font-weight: 800;" class="text-[#101D16] text-xs uppercase tracking-wider">Perlu Verifikasi</h2>
                <a href="{{ route('admin.bookings') }}" class="text-[#113D25] text-xs hover:underline" style="font-weight: 700;">Lihat Semua</a>
            </div>
            @if($pendingVerification->isEmpty())
                <div class="text-center py-8 my-auto">
                    <p class="text-[#526158] text-sm">Tidak ada yang perlu diverifikasi</p>
                </div>
            @else
                <div class="space-y-2.5 flex-1">
                    @foreach($pendingVerification->take(4) as $b)
                        <a href="{{ route('admin.bookings') }}" class="block p-3 bg-[#FEF6E0] rounded-[3px] border border-[#E8C872] hover:border-[#B8861E] transition-colors">
                            <div class="flex items-center justify-between gap-2">
                                <p style="font-weight: 700;" class="text-[#101D16] text-sm">{{ $b['customerName'] }}</p>
                                <x-status-badge type="payment" :status="$b['paymentStatus'] ?? 'belum_bayar'" />
                            </div>
                            <p class="text-[#526158] text-xs tabular-nums mt-0.5">
                                {{ $b['courtName'] }} • {{ \App\Services\GorService::formatTime($b['startHour']) }}–{{ \App\Services\GorService::formatTime($b['endHour']) }} WIB
                            </p>
                            <p class="text-[#0B2B1A] text-xs mt-1 tabular-nums" style="font-weight: 700;">
                                Transfer: {{ \App\Services\GorService::formatCurrency($b['paidAmount'] ?? $b['totalPrice']) }}
                            </p>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Jadwal Bermain Hari Ini --}}
    <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-[#ECEEEB]">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-[2px] bg-[#E7F3EC] border border-[#B4D8C1] flex items-center justify-center">
                    <x-icon name="calendar" class="w-4 h-4 text-[#114A2B]" />
                </div>
                <div>
                    <h2 style="font-weight: 800;" class="text-[#101D16] text-xs uppercase tracking-wider">Jadwal Bermain Hari Ini</h2>
                    <p class="text-xs text-[#526158]">3 lapangan (Merah, Hijau, Biru) • Tarif flat Rp 55.000/jam.</p>
                </div>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-[2px] bg-[#E7F3EC] text-[#114A2B] border border-[#B4D8C1] text-[11px] uppercase tracking-wider self-start" style="font-weight: 700;">
                {{ $todayScheduleBookings->count() }} booking aktif
            </span>
        </div>

        @if($todayScheduleBookings->isEmpty())
            <div class="rounded-[3px] border border-dashed border-[#DCE1DB] bg-[#FAFAF8] px-4 py-8 text-center">
                <x-icon name="calendar" class="w-6 h-6 text-[#9AA59D] mx-auto mb-2" />
                <p class="text-[#101D16] text-sm" style="font-weight: 700;">Tidak ada jadwal bermain untuk sisa hari ini.</p>
                <p class="text-[#526158] text-xs mt-1">Booking lunas yang dikonfirmasi akan muncul di sini.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach($todayScheduleBookings as $booking)
                    <div class="p-4 bg-[#FAFAF8] border border-[#DCE1DB] rounded-[3px] flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[#101D16] text-sm truncate" style="font-weight: 800;">{{ $booking->customer_name }}</p>
                            <p class="text-[#526158] text-xs mt-1">{{ $booking->court_name }}</p>
                            <p class="text-[#113D25] text-sm tabular-nums mt-2" style="font-weight: 700;">
                                {{ \App\Services\GorService::formatTime($booking->start_hour) }}–{{ \App\Services\GorService::formatTime($booking->end_hour) }} WIB
                            </p>
                        </div>
                        <span class="shrink-0 px-2 py-0.5 rounded-[2px] {{ $booking->start_hour <= $currentHour ? 'bg-[#E7F3EC] text-[#114A2B] border border-[#B4D8C1]' : 'bg-[#EBF3F8] text-[#1D5477] border border-[#C7DCE8]' }} text-[10px] uppercase tracking-wide" style="font-weight: 700;">
                            {{ $booking->start_hour <= $currentHour ? 'Sedang bermain' : 'Akan bermain' }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Recent bookings table --}}
    <div class="bg-white border border-[#DCE1DB] rounded-[3px] overflow-hidden">
        <div class="flex items-center justify-between p-5 border-b border-[#DCE1DB]">
            <h2 style="font-weight: 800;" class="text-[#101D16] text-xs uppercase tracking-wider">Booking Terbaru</h2>
            <a href="{{ route('admin.bookings') }}" class="text-[#113D25] text-sm flex items-center gap-1 hover:underline" style="font-weight: 700;">
                Lihat Semua <x-icon name="chevron-right" class="w-4 h-4" />
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#F6F5F0] border-b border-[#DCE1DB]">
                    <tr>
                        @foreach(['Kode', 'Pelanggan', 'Lapangan', 'Jadwal', 'Total', 'Pembayaran', 'Status'] as $h)
                            <th class="px-4 py-3 text-left text-[#526158] text-[11px] uppercase tracking-wider" style="font-weight: 700;">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentBookings as $i => $b)
                        <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-[#FAFAF8]' }} hover:bg-[#F2F6F3] transition-colors border-b border-[#ECEEEB]">
                            <td class="px-4 py-3 text-xs text-[#526158] font-mono">{{ $b['code'] }}</td>
                            <td class="px-4 py-3 text-sm text-[#101D16]" style="font-weight: 600;">{{ $b['customerName'] }}</td>
                            <td class="px-4 py-3 text-sm text-[#526158]">{{ $b['courtName'] }}</td>
                            <td class="px-4 py-3 text-sm text-[#526158] tabular-nums">
                                {{ $b['date'] }} {{ \App\Services\GorService::formatTime($b['startHour']) }}–{{ \App\Services\GorService::formatTime($b['endHour']) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-[#0B2B1A] tabular-nums" style="font-weight: 700;">
                                {{ \App\Services\GorService::formatCurrency($b['totalPrice']) }}
                            </td>
                            <td class="px-4 py-3">
                                <x-status-badge type="payment" :status="$b['paymentStatus'] ?? 'belum_bayar'" />
                            </td>
                            <td class="px-4 py-3">
                                <x-status-badge type="booking" :status="$b['status']" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function adminDashboardChart({ analytics }) {
    let chartInstance = null;
    return {
        analytics,
        mode: 'hourly',
        subtitleText() {
            if (this.mode === 'hourly') return 'Distribusi okupansi (%) dan pendapatan (Rp) per slot jam 07.00–22.00 WIB.';
            if (this.mode === 'daily') return 'Perbandingan okupansi (%) dan pendapatan harian dalam seminggu.';
            return 'Tren okupansi (%) dan total pendapatan 6 bulan terakhir.';
        },
        initChart() {
            this.$nextTick(() => this.renderChart());
        },
        setMode(newMode) {
            this.mode = newMode;
            this.renderChart();
        },
        renderChart() {
            const canvas = this.$refs.occupancyChart;
            if (!canvas || !window.Chart) return;
            const dataset = this.analytics[this.mode] || [];
            const labels = dataset.map(d => d.label);
            const revenues = dataset.map(d => d.revenue);
            const occupancies = dataset.map(d => d.occupancy);

            if (chartInstance) {
                chartInstance.destroy();
            }

            chartInstance = new window.Chart(canvas.getContext('2d'), {
                data: {
                    labels,
                    datasets: [
                        {
                            type: 'bar',
                            label: 'Pendapatan (Rp)',
                            data: revenues,
                            backgroundColor: '#113D25',
                            borderRadius: 2,
                            yAxisID: 'yRevenue',
                            order: 2
                        },
                        {
                            type: 'line',
                            label: 'Okupansi (%)',
                            data: occupancies,
                            borderColor: '#D9A736',
                            backgroundColor: '#D9A736',
                            borderWidth: 2.5,
                            pointRadius: 3.5,
                            pointBackgroundColor: '#D9A736',
                            tension: 0.25,
                            yAxisID: 'yOccupancy',
                            order: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'top',
                            align: 'end',
                            labels: {
                                boxWidth: 12,
                                color: '#526158',
                                font: { family: 'Plus Jakarta Sans', size: 11, weight: '600' }
                            }
                        },
                        tooltip: {
                            backgroundColor: '#0B2B1A',
                            titleColor: '#F6EBD0',
                            bodyColor: '#FFFFFF',
                            cornerRadius: 3,
                            callbacks: {
                                label: function(ctx) {
                                    if (ctx.datasetIndex === 0) {
                                        return ' Pendapatan: ' + window.formatRupiah(ctx.raw);
                                    }
                                    return ' Okupansi: ' + ctx.raw + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: '#526158', font: { family: 'Plus Jakarta Sans', size: 11 } }
                        },
                        yRevenue: {
                            type: 'linear',
                            position: 'left',
                            grid: { color: '#ECEEEB' },
                            border: { display: false },
                            ticks: {
                                color: '#526158',
                                font: { family: 'Plus Jakarta Sans', size: 11 },
                                callback: (v) => v >= 1000000 ? 'Rp ' + (v / 1000000).toFixed(1).replace('.0', '') + ' jt' : 'Rp ' + (v / 1000) + ' rb'
                            }
                        },
                        yOccupancy: {
                            type: 'linear',
                            position: 'right',
                            min: 0,
                            max: 100,
                            grid: { drawOnChartArea: false },
                            border: { display: false },
                            ticks: {
                                color: '#B8861E',
                                font: { family: 'Plus Jakarta Sans', size: 11, weight: '600' },
                                callback: (v) => v + '%'
                            }
                        }
                    }
                }
            });
        }
    };
}
</script>
@endpush
