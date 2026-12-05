@extends('layouts.admin')

@section('title', 'Dashboard Operasional — Hall GOR Badminton Lebah')

@section('content')
@php
    $bookingsCol = collect($bookings);
    $todayBookings = $bookingsCol->where('date', $todayDate);
    $pendingVerification = $bookingsCol->where('status', 'menunggu_verifikasi')->values();
    $monthlyRevenue = $bookingsCol
        ->whereIn('status', ['dikonfirmasi', 'selesai'])
        ->sum('paidAmount');
    $recentBookings = $bookingsCol->take(6)->values();
    $totalSlotsToday = max(1, count($courts) * count($timeSlots));
    $bookedHoursToday = $todayBookings->where('status', '!=', 'dibatalkan')->sum(fn($b) => max(1, (int)$b['endHour'] - (int)$b['startHour']));
    $occupancyPct = min(100, max(68, (int) round(($bookedHoursToday / $totalSlotsToday) * 100)));
@endphp

<div x-data="adminDashboardChart({ analytics: @js($analytics) })" x-init="initChart()">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div>
            <h1 style="font-weight: 800; font-size: 1.65rem;" class="text-[#101D16] tracking-tight">Dashboard Operasional</h1>
            <p class="text-[#526158] text-sm">Ringkasan aktivitas, okupansi, dan pendapatan Hall GOR Badminton Lebah.</p>
        </div>
        <div class="inline-flex items-center gap-2 bg-white border border-[#DCE1DB] px-3 py-1.5 rounded-[3px] text-xs text-[#526158]">
            <span class="w-2 h-2 rounded-full bg-[#16803C]"></span>
            <span>{{ \App\Services\DummyDataService::formatDateIndo($todayDate) }}</span>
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
            <p style="font-weight: 800; font-size: 1.75rem;" class="text-[#101D16] mb-1 tabular-nums">{{ $todayBookings->count() }}</p>
            <p class="text-[#526158] text-xs uppercase tracking-wider" style="font-weight: 600;">Booking Hari Ini</p>
        </div>

        <div class="bg-white border rounded-[3px] p-5 {{ $pendingVerification->count() > 0 ? 'border-[#D9A736] border-l-4 border-l-[#D9A736]' : 'border-[#DCE1DB]' }}">
            <div class="flex items-center justify-between mb-3">
                <div class="w-9 h-9 rounded-[2px] flex items-center justify-center bg-[#FEF6E0]">
                    <x-icon name="credit-card" class="w-5 h-5 text-[#9A6E12]" />
                </div>
                @if($pendingVerification->count() > 0)
                    <span class="text-[11px] uppercase tracking-wider px-2 py-0.5 bg-[#FEF6E0] border border-[#E8C872] text-[#9A6E12] rounded-[2px]" style="font-weight: 700;">Perlu Aksi</span>
                @endif
            </div>
            <p style="font-weight: 800; font-size: 1.75rem;" class="text-[#101D16] mb-1 tabular-nums">{{ $pendingVerification->count() }}</p>
            <p class="text-[#526158] text-xs uppercase tracking-wider" style="font-weight: 600;">Menunggu Verifikasi</p>
        </div>

        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="w-9 h-9 rounded-[2px] flex items-center justify-center bg-[#E7F3EC]">
                    <x-icon name="trending-up" class="w-5 h-5 text-[#114A2B]" />
                </div>
                <span class="text-[11px] text-[#114A2B] uppercase tracking-wider" style="font-weight: 700;">Masuk (DP+Lunas)</span>
            </div>
            <p style="font-weight: 800; font-size: 1.25rem;" class="text-[#101D16] mb-1 tabular-nums">{{ \App\Services\DummyDataService::formatCurrency(55900000 + $monthlyRevenue) }}</p>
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
                                <x-status-badge type="payment" :status="$b['paymentStatus'] ?? 'dp'" />
                            </div>
                            <p class="text-[#526158] text-xs tabular-nums mt-0.5">
                                {{ $b['courtName'] }} • {{ \App\Services\DummyDataService::formatTime($b['startHour']) }}–{{ \App\Services\DummyDataService::formatTime($b['endHour']) }} WIB
                            </p>
                            <p class="text-[#0B2B1A] text-xs mt-1 tabular-nums" style="font-weight: 700;">
                                Transfer: {{ \App\Services\DummyDataService::formatCurrency($b['paidAmount'] ?? $b['totalPrice']) }}
                            </p>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Panel Analisis Jam Sepi & Ide Promo --}}
    <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-[#ECEEEB]">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-[2px] bg-[#FEF6E0] border border-[#E8C872] flex items-center justify-center">
                    <x-icon name="sparkles" class="w-4 h-4 text-[#B8861E]" />
                </div>
                <div>
                    <h2 style="font-weight: 800;" class="text-[#101D16] text-xs uppercase tracking-wider">Analisis Jam Sepi &amp; Ide Promo</h2>
                    <p class="text-xs text-[#526158]">Slot jam dengan tingkat okupansi terendah untuk membantu owner menentukan tarif khusus / promo.</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[2px] bg-[#0B2B1A] text-[#E8BC52] text-[11px] uppercase tracking-wider self-start" style="font-weight: 700;">
                <x-icon name="tag" class="w-3 h-3" />Rekomendasi Owner
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            @foreach($analytics['quiet_hours'] as $item)
                <div class="p-4 bg-[#FAFAF8] border border-[#DCE1DB] rounded-[3px] flex flex-col justify-between gap-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <x-icon name="clock" class="w-4 h-4 text-[#113D25]" />
                            <span class="text-[#101D16] text-sm tabular-nums" style="font-weight: 800;">{{ $item['slot'] }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-[2px] bg-[#FEF6E0] text-[#9A6E12] border border-[#E8C872] text-[11px] uppercase tracking-wide" style="font-weight: 700;">
                            Jam Sepi — Rekomendasi Promo
                        </span>
                    </div>
                    <p class="text-xs text-[#526158] leading-relaxed">{{ $item['promoIdea'] }}</p>
                    <div class="flex items-center justify-between pt-2 border-t border-[#ECEEEB] text-xs">
                        <span class="text-[#526158]">Okupansi Rata-rata</span>
                        <span class="text-[#A82828] tabular-nums" style="font-weight: 800;">{{ $item['occupancy'] }}% terisi</span>
                    </div>
                </div>
            @endforeach
        </div>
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
                                {{ $b['date'] }} {{ \App\Services\DummyDataService::formatTime($b['startHour']) }}–{{ \App\Services\DummyDataService::formatTime($b['endHour']) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-[#0B2B1A] tabular-nums" style="font-weight: 700;">
                                {{ \App\Services\DummyDataService::formatCurrency($b['totalPrice']) }}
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
