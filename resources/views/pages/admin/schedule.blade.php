@extends('layouts.admin')

@section('title', 'Jadwal & Booking Offline — Panel Admin Lebah Badminton')

@section('content')
@php
    $activeCourts = collect($courts)->where('isActive', true)->values()->all();
@endphp

<div x-data="adminSchedulePage({
        courts: @js($activeCourts),
        bookings: @js($bookings),
        timeSlots: @js($timeSlots),
        today: '{{ $todayDate }}'
    })">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 style="font-weight: 800; font-size: 1.65rem;" class="text-[#101D16] tracking-tight mb-1">Jadwal Lapangan</h1>
            <p class="text-[#526158] text-sm">Pantau slot terisi/kosong dan buat booking offline untuk pelanggan walk-in atau WhatsApp.</p>
        </div>
        <button type="button" @click="openOfflineModal()"
                class="flex items-center gap-2 bg-[#D9A736] text-[#0B2B1A] px-4 py-2.5 rounded-[3px] hover:bg-[#E8BC52] transition-colors text-xs uppercase tracking-wider self-start"
                style="font-weight: 800;">
            <x-icon name="plus" class="w-4 h-4" />Buat Booking Offline / Admin
        </button>
    </div>

    {{-- Toast sukses --}}
    <div x-show="successToast" x-cloak class="bg-[#E7F3EC] border border-[#B4D8C1] rounded-[3px] p-3.5 mb-5 text-[#114A2B] text-sm flex items-center gap-2">
        <x-icon name="check-circle" class="w-4 h-4 flex-shrink-0" />
        <span x-text="successToast"></span>
    </div>

    {{-- Filters --}}
    <div class="flex flex-wrap gap-4 mb-6">
        <div>
            <label class="block text-[#101D16] mb-1.5 text-xs uppercase tracking-wider" style="font-weight: 700;">Lapangan</label>
            <select x-model="selectedCourtId"
                    class="px-3.5 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-[#101D16] text-sm">
                <template x-for="c in courts" :key="c.id">
                    <option :value="c.id" x-text="c.name + ' — ' + window.formatRupiah(c.pricePerHour) + '/jam'"></option>
                </template>
            </select>
        </div>
        <div>
            <label class="block text-[#101D16] mb-1.5 text-xs uppercase tracking-wider" style="font-weight: 700;">Tanggal</label>
            <input type="date" x-model="selectedDate"
                   class="px-3.5 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-[#101D16] text-sm tabular-nums" />
        </div>
    </div>

    {{-- Legend 5 status --}}
    <div class="flex flex-wrap gap-4 mb-5 text-xs uppercase tracking-wider" style="font-weight: 600;">
        @foreach([
            ['color' => 'bg-[#E7F3EC] border border-[#16803C]', 'label' => 'Tersedia'],
            ['color' => 'bg-[#0B2B1A] border border-[#D9A736]', 'label' => 'Dikonfirmasi (Lunas)'],
            ['color' => 'bg-[#1D5477] border border-[#133A54]', 'label' => 'Dikonfirmasi (DP)'],
            ['color' => 'bg-[#D9A736] border border-[#B8861E]', 'label' => 'Menunggu Verifikasi'],
            ['color' => 'bg-[#E4E7E1] border border-[#CFD6CE]', 'label' => 'Menunggu Pembayaran'],
        ] as $l)
            <div class="flex items-center gap-1.5">
                <div class="w-3 h-3 rounded-[2px] {{ $l['color'] }}"></div>
                <span class="text-[#526158]">{{ $l['label'] }}</span>
            </div>
        @endforeach
    </div>

    {{-- Grid Slot --}}
    <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5">
        <div class="grid grid-cols-4 sm:grid-cols-6 md:grid-cols-8 gap-2">
            <template x-for="hour in timeSlots" :key="hour">
                <button type="button"
                        @click="onSlotClick(hour)"
                        :class="slotClass(hour)"
                        :title="slotTitle(hour)"
                        class="py-3 rounded-[3px] text-sm text-center tabular-nums transition-opacity hover:opacity-90"
                        style="font-weight: 700;">
                    <div x-text="window.formatHour(hour)"></div>
                    <template x-if="getSlotBooking(hour)">
                        <div class="text-[10px] mt-0.5 opacity-90 truncate px-1" style="font-weight: 600;"
                             x-text="slotSubtitle(getSlotBooking(hour))"></div>
                    </template>
                    <template x-if="!getSlotBooking(hour)">
                        <div class="text-[10px] mt-0.5 opacity-75" style="font-weight: 600;">Kosong</div>
                    </template>
                </button>
            </template>
        </div>
    </div>

    {{-- Detail Booking pada tanggal & lapangan terpilih --}}
    <template x-if="relevantBookings().length > 0">
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-5">
            <h3 style="font-weight: 800;" class="text-[#101D16] mb-4 text-xs uppercase tracking-wider">
                Detail Booking — <span x-text="selectedDate"></span>
            </h3>
            <div class="space-y-2.5">
                <template x-for="b in relevantBookings()" :key="b.id">
                    <div class="flex flex-wrap items-center justify-between gap-3 p-3 bg-[#FAFAF8] border border-[#ECEEEB] rounded-[3px]">
                        <div>
                            <div class="flex items-center gap-2">
                                <p style="font-weight: 700;" class="text-[#101D16] text-sm" x-text="b.customerName"></p>
                                <span x-show="b.bookingSource === 'offline'" class="px-1.5 py-0.5 bg-[#EEF1EC] border border-[#CFD6CE] text-[#113D25] rounded-[2px] text-[10px] uppercase" style="font-weight: 700;">Offline</span>
                            </div>
                            <p class="text-[#526158] text-xs tabular-nums">
                                <span x-text="window.formatHour(b.startHour) + ' – ' + window.formatHour(b.endHour) + ' WIB'"></span>
                                • <span class="font-mono" x-text="b.code"></span>
                                • <span x-text="window.formatRupiah(b.totalPrice)"></span>
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span :class="paymentBadgeClass(b.paymentStatus)"
                                  class="px-2 py-0.5 rounded-[2px] border text-[11px] uppercase tracking-wider"
                                  style="font-weight: 700;"
                                  x-text="paymentLabel(b.paymentStatus)"></span>
                            <span :class="bookingBadgeClass(b.status)"
                                  class="px-2 py-0.5 rounded-[2px] border text-[11px] uppercase tracking-wider"
                                  style="font-weight: 700;"
                                  x-text="bookingLabel(b.status)"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>

    <template x-if="relevantBookings().length === 0">
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-8 text-center">
            <p class="text-[#526158] text-sm">Belum ada booking untuk lapangan dan tanggal ini. Klik slot kosong atau tombol "Buat Booking Offline / Admin" untuk menambahkan.</p>
        </div>
    </template>

    {{-- Modal Buat Booking Offline / Admin --}}
    <div x-show="offlineModal" x-cloak class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] w-full max-w-lg max-h-[92vh] overflow-y-auto" @click.outside="offlineModal = false">
            <div class="flex items-center justify-between p-5 border-b border-[#ECEEEB]">
                <div>
                    <h2 style="font-weight: 800;" class="text-[#101D16]">Buat Booking Offline / Admin</h2>
                    <p class="text-xs text-[#526158]">Input pemesanan walk-in atau reservasi via WhatsApp.</p>
                </div>
                <button type="button" @click="offlineModal = false" class="p-1.5 hover:bg-[#F6F5F0] rounded-[2px]">
                    <x-icon name="x" class="w-5 h-5 text-[#526158]" />
                </button>
            </div>

            <form @submit.prevent="submitOfflineBooking()" class="p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[#101D16] mb-1 text-xs uppercase tracking-wider" style="font-weight: 700;">Lapangan</label>
                        <select x-model="offlineForm.courtId" @change="offlineForm.selectedHours = []"
                                class="w-full px-3 py-2 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] text-sm">
                            <template x-for="c in courts" :key="c.id">
                                <option :value="c.id" x-text="c.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[#101D16] mb-1 text-xs uppercase tracking-wider" style="font-weight: 700;">Tanggal</label>
                        <input type="date" x-model="offlineForm.date" @change="offlineForm.selectedHours = []" required
                               class="w-full px-3 py-2 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] text-sm tabular-nums" />
                    </div>
                </div>

                <div>
                    <label class="block text-[#101D16] mb-1.5 text-xs uppercase tracking-wider" style="font-weight: 700;">Pilih Slot Jam Kosong (Berurutan)</label>
                    <div class="grid grid-cols-4 sm:grid-cols-6 gap-1.5">
                        <template x-for="h in timeSlots" :key="h">
                            <button type="button"
                                    @click="toggleOfflineHour(h)"
                                    :disabled="isHourOccupiedForForm(h)"
                                    :class="isHourOccupiedForForm(h)
                                        ? 'bg-[#ECEEEB] border-[#DCE1DB] text-[#9AA69F] cursor-not-allowed line-through'
                                        : (offlineForm.selectedHours.includes(h)
                                            ? 'bg-[#0B2B1A] border-[#D9A736] text-[#E8BC52]'
                                            : 'bg-[#F2F8F4] border-[#B4D8C1] text-[#114A2B] hover:bg-[#113D25] hover:text-white')"
                                    class="py-2 rounded-[2px] border text-xs tabular-nums" style="font-weight: 700;"
                                    x-text="window.formatHour(h)"></button>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[#101D16] mb-1 text-xs uppercase tracking-wider" style="font-weight: 700;">Nama Pelanggan</label>
                        <input type="text" x-model="offlineForm.customerName" required placeholder="Nama lengkap / Klub"
                               class="w-full px-3 py-2 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] text-sm" />
                    </div>
                    <div>
                        <label class="block text-[#101D16] mb-1 text-xs uppercase tracking-wider" style="font-weight: 700;">No. HP / WhatsApp</label>
                        <input type="tel" x-model="offlineForm.customerPhone" required placeholder="0812xxxx"
                               class="w-full px-3 py-2 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] text-sm" />
                    </div>
                </div>

                <div>
                    <label class="block text-[#101D16] mb-1.5 text-xs uppercase tracking-wider" style="font-weight: 700;">Tipe Pembayaran</label>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" @click="offlineForm.paymentType = 'belum_bayar'"
                                :class="offlineForm.paymentType === 'belum_bayar' ? 'bg-[#0B2B1A] text-[#F6EBD0] border-[#0B2B1A]' : 'bg-[#FAFAF8] text-[#101D16] border-[#CFD6CE]'"
                                class="py-2 px-3 rounded-[3px] border text-xs" style="font-weight: 700;">
                            Belum Bayar
                        </button>
                        <button type="button" @click="offlineForm.paymentType = 'dp'"
                                :class="offlineForm.paymentType === 'dp' ? 'bg-[#0B2B1A] text-[#F6EBD0] border-[#0B2B1A]' : 'bg-[#FAFAF8] text-[#101D16] border-[#CFD6CE]'"
                                class="py-2 px-3 rounded-[3px] border text-xs" style="font-weight: 700;">
                            DP (50%)
                        </button>
                        <button type="button" @click="offlineForm.paymentType = 'lunas'"
                                :class="offlineForm.paymentType === 'lunas' ? 'bg-[#0B2B1A] text-[#F6EBD0] border-[#0B2B1A]' : 'bg-[#FAFAF8] text-[#101D16] border-[#CFD6CE]'"
                                class="py-2 px-3 rounded-[3px] border text-xs" style="font-weight: 700;">
                            Lunas (100%)
                        </button>
                    </div>
                </div>

                <div class="bg-[#F6F5F0] border border-[#DCE1DB] rounded-[3px] p-3 text-sm flex items-center justify-between">
                    <span class="text-[#526158]">Estimasi Total (<span x-text="offlineForm.selectedHours.length"></span> jam)</span>
                    <span class="text-[#0B2B1A] tabular-nums" style="font-weight: 800;" x-text="window.formatRupiah(offlineTotal())"></span>
                </div>

                <p x-show="offlineError" x-cloak x-text="offlineError" class="text-xs text-[#A82828]"></p>

                <div class="flex gap-2.5 pt-1">
                    <button type="button" @click="offlineModal = false" class="flex-1 py-2.5 border border-[#CFD6CE] text-[#101D16] rounded-[3px] text-sm" style="font-weight: 600;">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 bg-[#0B2B1A] text-[#F6EBD0] rounded-[3px] hover:bg-[#14452B] text-sm" style="font-weight: 700;">Simpan Booking Offline</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function adminSchedulePage({ courts, bookings, timeSlots, today }) {
    return {
        courts,
        bookings,
        timeSlots,
        selectedCourtId: courts[0]?.id || '',
        selectedDate: today,
        offlineModal: false,
        offlineError: '',
        successToast: '',
        offlineForm: {
            courtId: courts[0]?.id || '',
            date: today,
            selectedHours: [],
            customerName: '',
            customerPhone: '',
            paymentType: 'lunas',
        },

        relevantBookings() {
            return this.bookings.filter(b => b.courtId === this.selectedCourtId && b.date === this.selectedDate && b.status !== 'dibatalkan');
        },

        getSlotBooking(hour) {
            return this.relevantBookings().find(b => hour >= b.startHour && hour < b.endHour) || null;
        },

        slotClass(hour) {
            const b = this.getSlotBooking(hour);
            if (!b) return 'bg-[#F2F8F4] text-[#114A2B] border border-[#B4D8C1] cursor-pointer';
            if (b.status === 'dikonfirmasi') {
                return b.paymentStatus === 'dp'
                    ? 'bg-[#1D5477] text-white border border-[#133A54]'
                    : 'bg-[#0B2B1A] text-[#E8BC52] border border-[#D9A736]';
            }
            if (b.status === 'menunggu_verifikasi') return 'bg-[#D9A736] text-[#0B2B1A] border border-[#B8861E]';
            return 'bg-[#ECEEEB] text-[#526158] border border-[#CFD6CE]';
        },

        slotSubtitle(b) {
            const name = (b.customerName || '').split(' ')[0];
            if (b.status === 'dikonfirmasi' && b.paymentStatus === 'dp') return name + ' (DP)';
            return name;
        },

        slotTitle(hour) {
            const b = this.getSlotBooking(hour);
            if (!b) return 'Tersedia — klik untuk buat booking offline';
            return `${b.customerName} (${b.code}) — ${this.bookingLabel(b.status)} / ${this.paymentLabel(b.paymentStatus)}`;
        },

        onSlotClick(hour) {
            if (!this.getSlotBooking(hour)) {
                this.openOfflineModal(hour);
            }
        },

        openOfflineModal(prefillHour = null) {
            this.offlineError = '';
            this.offlineForm = {
                courtId: this.selectedCourtId,
                date: this.selectedDate,
                selectedHours: prefillHour !== null ? [prefillHour] : [],
                customerName: '',
                customerPhone: '',
                paymentType: 'lunas',
            };
            this.offlineModal = true;
        },

        isHourOccupiedForForm(hour) {
            return this.bookings.some(b =>
                b.courtId === this.offlineForm.courtId &&
                b.date === this.offlineForm.date &&
                b.status !== 'dibatalkan' &&
                hour >= b.startHour &&
                hour < b.endHour
            );
        },

        toggleOfflineHour(hour) {
            if (this.isHourOccupiedForForm(hour)) return;
            const cur = this.offlineForm.selectedHours;
            if (cur.includes(hour)) {
                this.offlineForm.selectedHours = cur.filter(h => h !== hour);
                return;
            }
            const next = [...cur, hour].sort((a, b) => a - b);
            for (let i = 1; i < next.length; i++) {
                if (next[i] - next[i - 1] > 1) {
                    this.offlineForm.selectedHours = [hour];
                    return;
                }
            }
            this.offlineForm.selectedHours = next;
        },

        offlineTotal() {
            const c = this.courts.find(ct => ct.id === this.offlineForm.courtId);
            return c ? c.pricePerHour * this.offlineForm.selectedHours.length : 0;
        },

        submitOfflineBooking() {
            if (this.offlineForm.selectedHours.length === 0) {
                this.offlineError = 'Pilih minimal 1 slot jam bermain.';
                return;
            }
            const sorted = [...this.offlineForm.selectedHours].sort((a, b) => a - b);
            const court = this.courts.find(ct => ct.id === this.offlineForm.courtId) || this.courts[0];
            const total = this.offlineTotal();
            const pType = this.offlineForm.paymentType;
            const paid = pType === 'lunas' ? total : (pType === 'dp' ? Math.round(total * 0.5) : 0);
            const status = pType === 'belum_bayar' ? 'menunggu_pembayaran' : 'dikonfirmasi';
            const code = 'LB-' + this.offlineForm.date.replace(/-/g, '') + '-' + Math.floor(100 + Math.random() * 899);

            this.bookings.unshift({
                id: 'bkg-off-' + Date.now(),
                code,
                customerId: 'offline',
                customerName: this.offlineForm.customerName.trim(),
                customerEmail: '-',
                customerPhone: this.offlineForm.customerPhone.trim(),
                courtId: court.id,
                courtName: court.name,
                date: this.offlineForm.date,
                startHour: sorted[0],
                endHour: sorted[sorted.length - 1] + 1,
                totalPrice: total,
                paidAmount: paid,
                remainingAmount: Math.max(0, total - paid),
                paymentScheme: pType === 'dp' ? 'dp' : 'lunas',
                paymentStatus: pType,
                status,
                bookingSource: 'offline',
                createdAt: new Date().toISOString(),
            });

            this.selectedCourtId = court.id;
            this.selectedDate = this.offlineForm.date;
            this.offlineModal = false;
            this.successToast = `Booking offline ${code} untuk ${this.offlineForm.customerName} berhasil ditambahkan ke jadwal.`;
            setTimeout(() => { this.successToast = ''; }, 4000);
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

        paymentLabel(p) {
            return { belum_bayar: 'Belum Bayar', dp: 'DP (50%)', lunas: 'Lunas' }[p] || 'Belum Bayar';
        },

        paymentBadgeClass(p) {
            return {
                belum_bayar: 'bg-[#FDECEC] text-[#A82828] border-[#F2BCBC]',
                dp: 'bg-[#FEF6E0] text-[#9A6E12] border-[#E8C872]',
                lunas: 'bg-[#E7F3EC] text-[#114A2B] border-[#B4D8C1]',
            }[p] || 'bg-[#FDECEC] text-[#A82828] border-[#F2BCBC]';
        }
    };
}
</script>
@endpush
