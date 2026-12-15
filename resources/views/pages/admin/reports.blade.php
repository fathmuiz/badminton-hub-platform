@extends('layouts.admin')

@section('title', 'Laporan Pendapatan — Panel Admin Lebah Badminton')

@section('content')
@php
    $monthDefault = substr($todayDate, 0, 7);
    $rangeFromDefault = \Carbon\Carbon::parse($todayDate)->subDays(7)->format('Y-m-d');
    $rangeToDefault = \Carbon\Carbon::parse($todayDate)->addDays(7)->format('Y-m-d');
@endphp

<div x-data="adminReportsPage({
        bookings: @js($bookings),
        payments: @js($paymentTransactions ?? []),
        courts: @js($courts ?? []),
        today: @js($todayDate),
        monthDefault: @js($monthDefault),
        rangeFromDefault: @js($rangeFromDefault),
        rangeToDefault: @js($rangeToDefault)
    })" x-init="initChart()">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 style="font-weight: 800; font-size: 1.65rem;" class="text-[#101D16] tracking-tight">Laporan</h1>
            <p class="text-[#526158] text-sm">Laporan harian, bulanan, serta rincian uang masuk.</p>
        </div>
        <div class="flex gap-2 no-print">
            <button type="button" @click="openPrintReport()"
                    class="flex items-center gap-2 px-4 py-2 bg-white border border-[#CFD6CE] text-[#101D16] rounded-[3px] hover:border-[#113D25] text-xs uppercase tracking-wider transition-colors"
                    style="font-weight: 700;">
                <x-icon name="printer" class="w-4 h-4" />Cetak / PDF
            </button>
            <button type="button" @click="exportCsv()"
                    class="flex items-center gap-2 px-4 py-2 bg-[#0B2B1A] text-[#F6EBD0] rounded-[3px] hover:bg-[#14452B] text-xs uppercase tracking-wider transition-colors"
                    style="font-weight: 700;">
                <x-icon name="download" class="w-4 h-4 text-[#E8BC52]" />Export CSV
            </button>
        </div>
    </div>

    {{-- Tab Mode: Harian / Bulanan / Rentang Tanggal --}}
    <div class="inline-flex border border-[#CFD6CE] bg-white rounded-[3px] p-0.5 mb-5 no-print">
        <button type="button" @click="setReportMode('daily')"
                :class="reportMode === 'daily' ? 'bg-[#0B2B1A] text-[#F6EBD0]' : 'text-[#526158] hover:text-[#101D16]'"
                class="px-4 py-2 rounded-[2px] text-xs uppercase tracking-wider transition-colors" style="font-weight: 700;">
            Laporan Harian
        </button>
        <button type="button" @click="setReportMode('monthly')"
                :class="reportMode === 'monthly' ? 'bg-[#0B2B1A] text-[#F6EBD0]' : 'text-[#526158] hover:text-[#101D16]'"
                class="px-4 py-2 rounded-[2px] text-xs uppercase tracking-wider transition-colors" style="font-weight: 700;">
            Laporan Bulanan
        </button>
        <button type="button" @click="setReportMode('range')"
                :class="reportMode === 'range' ? 'bg-[#0B2B1A] text-[#F6EBD0]' : 'text-[#526158] hover:text-[#101D16]'"
                class="px-4 py-2 rounded-[2px] text-xs uppercase tracking-wider transition-colors" style="font-weight: 700;">
            Rentang Tanggal
        </button>
    </div>

    {{-- Filters --}}
    <div class="flex flex-wrap gap-3 mb-6 no-print">
        <template x-if="reportMode === 'daily'">
            <div>
                <label class="block text-[#101D16] mb-1.5 text-xs uppercase tracking-wider" style="font-weight: 700;">Pilih Tanggal</label>
                <input type="date" x-model="dailyDate" @change="updateChart()"
                       class="px-3.5 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-[#101D16] text-sm tabular-nums" />
            </div>
        </template>

        <template x-if="reportMode === 'monthly'">
            <div>
                <label class="block text-[#101D16] mb-1.5 text-xs uppercase tracking-wider" style="font-weight: 700;">Pilih Bulan</label>
                <input type="month" x-model="monthlyMonth" @change="updateChart()"
                       class="px-3.5 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-[#101D16] text-sm tabular-nums" />
            </div>
        </template>

        <template x-if="reportMode === 'range'">
            <div class="flex flex-wrap gap-3">
                <div>
                    <label class="block text-[#101D16] mb-1.5 text-xs uppercase tracking-wider" style="font-weight: 700;">Dari Tanggal</label>
                    <input type="date" x-model="dateFrom" @change="updateChart()"
                           class="px-3.5 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-[#101D16] text-sm tabular-nums" />
                </div>
                <div>
                    <label class="block text-[#101D16] mb-1.5 text-xs uppercase tracking-wider" style="font-weight: 700;">Sampai Tanggal</label>
                    <input type="date" x-model="dateTo" @change="updateChart()"
                           class="px-3.5 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-[#101D16] text-sm tabular-nums" />
                </div>
            </div>
        </template>

        <div>
            <label class="block text-[#101D16] mb-1.5 text-xs uppercase tracking-wider" style="font-weight: 700;">Status Booking</label>
            <select x-model="filterStatus" @change="updateChart()"
                    class="px-3.5 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-[#101D16] text-sm">
                <option value="">Semua Status</option>
                <option value="menunggu_pembayaran">Menunggu Pembayaran</option>
                <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                <option value="dikonfirmasi">Dikonfirmasi</option>
                <option value="selesai">Selesai</option>
                <option value="dibatalkan">Dibatalkan</option>
            </select>
        </div>
    </div>

    {{-- Summary KPI --}}
    <div class="grid grid-cols-2 md:grid-cols-3 bg-white border border-[#DCE1DB] rounded-[3px] divide-x divide-y md:divide-y-0 divide-[#DCE1DB] mb-6">
        <div class="p-5">
            <p class="tabular-nums" style="font-weight: 800; font-size: 1.5rem; color: #0B2B1A;" x-text="filtered().length"></p>
            <p class="text-[#526158] text-xs uppercase tracking-wider mt-1" style="font-weight: 600;">Total Transaksi</p>
        </div>
        <div class="p-5">
            <p class="tabular-nums" style="font-weight: 800; font-size: 1.15rem; color: #114A2B;" x-text="window.formatRupiah(totalPaidRevenue())"></p>
            <p class="text-[#526158] text-xs uppercase tracking-wider mt-1" style="font-weight: 600;">Total Uang Masuk</p>
        </div>

        <div class="p-5">
            <p class="tabular-nums" style="font-weight: 800; font-size: 1.5rem; color: #A82828;" x-text="filteredBookings().filter(booking => booking.status === 'dibatalkan').length"></p>
            <p class="text-[#526158] text-xs uppercase tracking-wider mt-1" style="font-weight: 600;">Dibatalkan</p>
        </div>
    </div>

    {{-- Chart.js Pendapatan per Lapangan --}}
    <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5">
        <h3 style="font-weight: 800;" class="text-[#101D16] mb-4 text-xs uppercase tracking-wider">Pendapatan per Lapangan (Uang Masuk)</h3>
        <div class="relative h-52">
            <canvas x-ref="courtRevenueChart"></canvas>
        </div>
    </div>

    {{-- Transactions Table --}}
    <div class="bg-white border border-[#DCE1DB] rounded-[3px] overflow-hidden">
        <div class="p-5 border-b border-[#DCE1DB]">
            <h3 style="font-weight: 800;" class="text-[#101D16] text-xs uppercase tracking-wider">
                Rincian Transaksi (<span x-text="filtered().length"></span>)
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#F6F5F0] border-b border-[#DCE1DB]">
                    <tr>
                        @foreach(['Kode Booking', 'Pelanggan', 'Lapangan', 'Uang Diterima', 'Jam Main', 'Tanggal Pembayaran', 'Jenis', 'Channel', 'Status Booking'] as $h)
                            <th class="px-4 py-3 text-left text-[#526158] text-[11px] uppercase tracking-wider" style="font-weight: 700;">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(payment, i) in filtered()" :key="payment.id">
                        <tr :class="i % 2 === 0 ? 'bg-white' : 'bg-[#FAFAF8]'" class="border-b border-[#ECEEEB]">
                            <td class="px-4 py-3 text-xs text-[#526158] font-mono" x-text="payment.bookingCode"></td>
                            <td class="px-4 py-3 text-sm text-[#101D16]" style="font-weight: 600;" x-text="payment.customerName"></td>
                            <td class="px-4 py-3 text-sm text-[#526158]" x-text="payment.courtName"></td>
                            <td class="px-4 py-3 text-sm text-[#0B2B1A] tabular-nums" style="font-weight: 700;" x-text="window.formatRupiah(payment.amount)"></td>
                            <td class="px-4 py-3 text-sm text-[#526158] tabular-nums" x-text="window.formatHour(payment.startHour) + '–' + window.formatHour(payment.endHour)"></td>
                            <td class="px-4 py-3 text-sm text-[#526158] tabular-nums" x-text="payment.paidAt"></td>
                            <td class="px-4 py-3">
                                <span :class="paymentBadgeClass(payment.purpose)"
                                      class="inline-flex items-center px-2 py-0.5 rounded-[2px] text-[11px] uppercase border whitespace-nowrap"
                                      style="font-weight: 700;"
                                      x-text="paymentLabel(payment.purpose)"></span>
                            </td>
                            <td class="px-4 py-3 text-sm text-[#526158]" x-text="channelLabel(payment.channel)"></td>
                            <td class="px-4 py-3">
                                <span :class="bookingBadgeClass(payment.bookingStatus)"
                                      class="inline-flex items-center px-2 py-0.5 rounded-[2px] text-[11px] uppercase border whitespace-nowrap"
                                      style="font-weight: 700;"
                                      x-text="bookingLabel(payment.bookingStatus)"></span>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filtered().length === 0" x-cloak>
                        <td colspan="9" class="px-4 py-10 text-center text-[#526158] text-sm">Tidak ada data dalam periode ini</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div x-show="filtered().length > 0" class="p-4 bg-[#0B2B1A] text-[#F6EBD0] flex flex-wrap justify-between items-center gap-2">
            <span style="font-weight: 600;" class="text-sm">Total Uang Masuk (Dikonfirmasi &amp; Selesai)</span>
            <span class="tabular-nums text-[#E8BC52]" style="font-weight: 800; font-size: 1.125rem;" x-text="window.formatRupiah(totalPaidRevenue())"></span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function adminReportsPage({ bookings, payments, courts, today, monthDefault, rangeFromDefault, rangeToDefault }) {
    let chart = null;
    return {
        bookings,
        payments: payments || [],
        courts: courts || [],
        reportMode: 'monthly', // 'daily' | 'monthly' | 'range'
        dailyDate: today,
        monthlyMonth: monthDefault,
        dateFrom: rangeFromDefault,
        dateTo: rangeToDefault,
        filterStatus: '',

        initChart() {
            this.$nextTick(() => this.updateChart());
        },

        setReportMode(mode) {
            this.reportMode = mode;
            this.$nextTick(() => this.updateChart());
        },

        openPrintReport() {
            const url = new URL('{{ route('admin.reports.print') }}', window.location.origin);
            url.searchParams.set('mode', this.reportMode);
            if (this.reportMode === 'daily') {
                url.searchParams.set('date', this.dailyDate);
            } else if (this.reportMode === 'monthly') {
                url.searchParams.set('month', this.monthlyMonth);
            } else {
                url.searchParams.set('from', this.dateFrom);
                url.searchParams.set('to', this.dateTo);
            }
            if (this.filterStatus) {
                url.searchParams.set('status', this.filterStatus);
            }
            window.open(url.toString(), '_blank', 'noopener,noreferrer');
        },

        filteredBookings() {
            return this.bookings.filter(booking => {
                let matchPeriod = true;
                if (this.reportMode === 'daily') {
                    matchPeriod = booking.date === this.dailyDate;
                } else if (this.reportMode === 'monthly') {
                    matchPeriod = booking.date.startsWith(this.monthlyMonth);
                } else {
                    matchPeriod = booking.date >= this.dateFrom && booking.date <= this.dateTo;
                }
                const matchStatus = !this.filterStatus || booking.status === this.filterStatus;
                return matchPeriod && matchStatus;
            });
        },

        filtered() {
            return this.payments.filter(payment => {
                let matchPeriod = true;
                if (this.reportMode === 'daily') {
                    matchPeriod = payment.paidDate === this.dailyDate;
                } else if (this.reportMode === 'monthly') {
                    matchPeriod = payment.paidDate.startsWith(this.monthlyMonth);
                } else {
                    matchPeriod = payment.paidDate >= this.dateFrom && payment.paidDate <= this.dateTo;
                }
                const matchStatus = !this.filterStatus || payment.bookingStatus === this.filterStatus;
                return matchPeriod && matchStatus;
            });
        },

        totalPaidRevenue() {
            return this.filtered().reduce((sum, payment) => sum + Number(payment.amount || 0), 0);
        },


        updateChart() {
            const canvas = this.$refs.courtRevenueChart;
            if (!canvas || !window.Chart) return;

            const byCourt = {};
            this.courts.forEach(c => { byCourt[c.name] = 0; });
            this.filtered().forEach(payment => {
                byCourt[payment.courtName] = (byCourt[payment.courtName] || 0) + Number(payment.amount || 0);
            });

            const labels = Object.keys(byCourt);
            const values = Object.values(byCourt);

            if (chart) chart.destroy();
            chart = new window.Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Uang Masuk (Rp)',
                        data: values,
                        backgroundColor: ['#113D25', '#1D5E3A', '#D9A736'],
                        borderRadius: 2,
                        barThickness: 44,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0B2B1A',
                            titleColor: '#F6EBD0',
                            callbacks: {
                                label: ctx => ' Uang Masuk: ' + window.formatRupiah(ctx.raw)
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#526158', font: { family: 'Plus Jakarta Sans', size: 12, weight: '600' } } },
                        y: {
                            grid: { color: '#ECEEEB' },
                            border: { display: false },
                            ticks: {
                                color: '#526158',
                                font: { family: 'Plus Jakarta Sans', size: 11 },
                                callback: v => 'Rp ' + (v / 1000) + ' rb'
                            }
                        }
                    }
                }
            });
        },

        exportCsv() {
            const sanitizeCell = value => {
                let text = String(value ?? '');
                if (/^[=+@-]/.test(text)) text = "'" + text;
                return `"${text.replace(/"/g, '""')}"`;
            };
            const headers = ['Kode Booking', 'Pelanggan', 'Lapangan', 'Nominal', 'Jam Main', 'Waktu Diterima', 'Jenis', 'Channel', 'Status Booking'];
            const rows = this.filtered().map(payment => [
                payment.bookingCode,
                payment.customerName,
                payment.courtName,
                payment.amount,
                `${window.formatHour(payment.startHour)}-${window.formatHour(payment.endHour)}`,
                payment.paidAt,
                this.paymentLabel(payment.purpose),
                this.channelLabel(payment.channel),
                this.bookingLabel(payment.bookingStatus)
            ]);
            const csv = [headers, ...rows].map(row => row.map(sanitizeCell).join(',')).join('\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `laporan-lebah-badminton-${this.reportMode}.csv`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        },

        bookingLabel(s) {
            return {
                menunggu_pembayaran: 'Menunggu Pembayaran',
                menunggu_verifikasi: 'Menunggu Verifikasi',
                dikonfirmasi: 'Dikonfirmasi',
                selesai: 'Selesai',
                dibatalkan: 'Dibatalkan',
            }[s] || s;
        },

        bookingBadgeClass(s) {
            return {
                menunggu_pembayaran: 'bg-[#FEF6E0] text-[#9A6E12] border-[#E8C872]',
                menunggu_verifikasi: 'bg-[#EBF3F8] text-[#1D5477] border-[#BBD4E5]',
                dikonfirmasi: 'bg-[#E7F3EC] text-[#114A2B] border-[#B4D8C1]',
                selesai: 'bg-[#ECEEEB] text-[#455049] border-[#D1D6CF]',
                dibatalkan: 'bg-[#FDECEC] text-[#A82828] border-[#F2BCBC]',
            }[s] || 'bg-[#ECEEEB] text-[#455049] border-[#D1D6CF]';
        },

        paymentLabel(purpose) {
            return { full: 'Lunas' }[purpose] || 'Pembayaran';
        },

        paymentBadgeClass(purpose) {
            return {
                full: 'bg-[#E7F3EC] text-[#114A2B] border-[#B4D8C1]',
            }[purpose] || 'bg-[#ECEEEB] text-[#455049] border-[#D1D6CF]';
        },

        channelLabel(channel) {
            return { manual_transfer: 'Transfer Manual (riwayat lama)', cash: 'Tunai', qris: 'QRIS' }[channel] || channel;
        }
    };
}
</script>
@endpush
