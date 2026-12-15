@extends('layouts.admin')

@section('title', 'Booking Offline — Panel Admin Lebah Badminton')

@section('content')
@php
    $activeCourts = collect($courts)->where('isActive', true)->values()->all();
@endphp

<div x-data="adminOfflineBookingPage({
        courts: @js($activeCourts),
        bookings: @js($bookings),
        timeSlots: @js($timeSlots),
        today: @js($todayDate),
        clockNow: @js(now('Asia/Jakarta')->toIso8601String())
    })">
    <div class="mb-6">
        <h1 style="font-weight: 800; font-size: 1.65rem;" class="text-[#101D16] tracking-tight mb-1">Booking Offline</h1>
        <p class="text-[#526158] text-sm">Buat booking untuk pelanggan walk-in atau reservasi melalui WhatsApp.</p>
    </div>

    <div x-show="successToast" x-cloak class="bg-[#E7F3EC] border border-[#B4D8C1] rounded-[3px] p-3.5 mb-5 text-[#114A2B] text-sm flex items-center gap-2">
        <x-icon name="check-circle" class="w-4 h-4 flex-shrink-0" />
        <span x-text="successToast"></span>
    </div>

    <div class="bg-white border border-[#DCE1DB] rounded-[3px]">
        <div class="p-5 border-b border-[#ECEEEB]">
            <h2 style="font-weight: 800;" class="text-[#101D16]">Buat Booking Offline / Admin</h2>
            <p class="text-xs text-[#526158] mt-1">Pilih lapangan, tanggal, dan slot jam bermain.</p>
        </div>

        <form @submit.prevent="submitOfflineBooking()" class="p-5 space-y-5">
            <div>
                <label class="block text-[#101D16] mb-2 text-xs uppercase tracking-wider" style="font-weight: 700;">Pilih Lapangan</label>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <template x-for="c in courts" :key="c.id">
                        <button type="button" @click="selectOfflineCourt(c)"
                                :aria-pressed="String(offlineForm.courtId) === String(c.id)"
                                :class="offlineCourtCardClass(c)"
                                class="overflow-hidden rounded-[3px] border-2 bg-white text-left transition-all focus:outline-none focus:ring-2 focus:ring-offset-2">
                            <div class="relative aspect-video overflow-hidden rounded-[3px] bg-[#F2F4F1]">
                                <img :src="c.image" :alt="c.name" x-on:error="useCourtFallbackImage($event, c)" class="h-full w-full rounded-[3px] object-cover" />
                                <span :class="courtBadgeClass(c.color)" class="absolute left-2 top-2 rounded-[2px] px-2 py-1 text-[10px] uppercase tracking-wider" style="font-weight: 800;" x-text="courtColorLabel(c.color)"></span>
                            </div>
                            <div class="p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm text-[#101D16]" style="font-weight: 800;" x-text="c.name"></h3>
                                        <p class="mt-1 text-xs text-[#526158] tabular-nums" style="font-weight: 600;" x-text="window.formatRupiah(c.pricePerHour) + ' / jam'"></p>
                                    </div>
                                    <span x-show="String(offlineForm.courtId) === String(c.id)" x-cloak class="inline-flex shrink-0 items-center gap-1 text-xs text-[#113D25]" style="font-weight: 800;">
                                        <x-icon name="check-circle" class="h-4 w-4" />Dipilih
                                    </span>
                                </div>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            <div class="max-w-sm">
                <label class="block text-[#101D16] mb-1 text-xs uppercase tracking-wider" style="font-weight: 700;">Tanggal</label>
                <input type="date" x-model="offlineForm.date" @change="offlineForm.selectedHours = []; offlineError = ''" :min="today" required
                       class="w-full px-3 py-2 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] text-sm tabular-nums" />
            </div>

            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                    <label class="block text-[#101D16] text-xs uppercase tracking-wider" style="font-weight: 700;">Pilih Slot Jam (Berurutan)</label>
                    <p class="text-[11px] text-[#526158]">Jam operasional 07.00–22.00 WIB</p>
                </div>
                <div class="grid grid-cols-4 sm:grid-cols-6 md:grid-cols-8 lg:grid-cols-10 gap-2">
                    <template x-for="h in timeSlots" :key="h">
                        <button type="button"
                                @click="toggleOfflineHour(h)"
                                :disabled="isHourUnavailableForForm(h)"
                                :class="offlineHourClass(h)"
                                class="min-h-14 rounded-[3px] border text-xs tabular-nums transition-colors"
                                style="font-weight: 700;">
                            <span x-text="window.formatHour(h)"></span>
                            <span x-show="isHourPassedForForm(h)" class="mt-0.5 block text-[9px] uppercase tracking-wide">Sudah Lewat</span>
                            <span x-show="!isHourPassedForForm(h) && isHourOccupiedForForm(h)" class="mt-0.5 block text-[9px] uppercase tracking-wide">Terisi</span>
                        </button>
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
                <div class="grid grid-cols-2 gap-2 max-w-md">
                    <button type="button" @click="offlineForm.paymentType = 'belum_bayar'"
                            :class="offlineForm.paymentType === 'belum_bayar' ? 'bg-[#0B2B1A] text-[#F6EBD0] border-[#0B2B1A]' : 'bg-[#FAFAF8] text-[#101D16] border-[#CFD6CE]'"
                            class="py-2 px-3 rounded-[3px] border text-xs" style="font-weight: 700;">
                        Belum Bayar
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

            <div class="flex justify-end pt-1">
                <button type="submit" :disabled="submittingOffline" class="w-full sm:w-auto sm:min-w-56 px-5 py-2.5 bg-[#0B2B1A] text-[#F6EBD0] rounded-[3px] hover:bg-[#14452B] text-sm disabled:opacity-60" style="font-weight: 700;" x-text="submittingOffline ? 'Menyimpan...' : 'Simpan Booking Offline'"></button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function adminOfflineBookingPage({ courts, bookings, timeSlots, today, clockNow }) {
    const csrf = document.querySelector('meta[name=csrf-token]').content;

    return {
        courts,
        bookings,
        timeSlots,
        today,
        clockNow,
        clockInterval: null,
        offlineError: '',
        submittingOffline: false,
        successToast: '',
        offlineForm: {
            courtId: String(courts[0]?.id || ''),
            date: today,
            selectedHours: [],
            customerName: '',
            customerPhone: '',
            paymentType: 'lunas',
        },

        init() {
            this.clockInterval = window.setInterval(() => {
                this.clockNow = new Date().toISOString();
            }, 30000);
        },

        selectOfflineCourt(court) {
            if (String(this.offlineForm.courtId) === String(court.id)) return;
            this.offlineForm.courtId = String(court.id);
            this.offlineForm.selectedHours = [];
            this.offlineError = '';
        },

        useCourtFallbackImage(event, court) {
            const image = event.target;
            if (image.dataset.fallbackApplied === 'true') return;
            image.dataset.fallbackApplied = 'true';
            image.src = court.fallbackImage;
        },

        courtPalette(color) {
            return {
                merah: { border: 'border-[#B83437]', ring: 'ring-[#F4C6C7]', badge: 'bg-[#B83437] text-white' },
                hijau: { border: 'border-[#16803C]', ring: 'ring-[#B4D8C1]', badge: 'bg-[#16803C] text-white' },
                biru: { border: 'border-[#2257A4]', ring: 'ring-[#BBD4E5]', badge: 'bg-[#2257A4] text-white' },
            }[color] || { border: 'border-[#113D25]', ring: 'ring-[#B4D8C1]', badge: 'bg-[#113D25] text-white' };
        },

        offlineCourtCardClass(court) {
            const palette = this.courtPalette(court.color);
            const isSelected = String(this.offlineForm.courtId) === String(court.id);
            return isSelected
                ? `${palette.border} ring-2 ${palette.ring} shadow-md`
                : 'border-[#DCE1DB] hover:border-[#9AA69F]';
        },

        courtBadgeClass(color) {
            return this.courtPalette(color).badge;
        },

        courtColorLabel(color) {
            return { merah: 'Lapangan Merah', hijau: 'Lapangan Hijau', biru: 'Lapangan Biru' }[color] || 'Lapangan';
        },

        jakartaClock() {
            const parts = new Intl.DateTimeFormat('en-US', {
                timeZone: 'Asia/Jakarta',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23',
            }).formatToParts(new Date(this.clockNow));
            const values = Object.fromEntries(parts.map(part => [part.type, part.value]));

            return {
                date: `${values.year}-${values.month}-${values.day}`,
                minuteOfDay: Number(values.hour) * 60 + Number(values.minute),
            };
        },

        isHourPassedForForm(hour) {
            if (!this.offlineForm.date) return false;
            const nowWib = this.jakartaClock();
            return this.offlineForm.date < nowWib.date
                || (this.offlineForm.date === nowWib.date && hour * 60 <= nowWib.minuteOfDay);
        },

        isHourOccupiedForForm(hour) {
            return this.bookings.some(booking =>
                String(booking.courtId) === String(this.offlineForm.courtId)
                && booking.date === this.offlineForm.date
                && booking.status !== 'dibatalkan'
                && hour >= booking.startHour
                && hour < booking.endHour
            );
        },

        isHourUnavailableForForm(hour) {
            return this.isHourPassedForForm(hour) || this.isHourOccupiedForForm(hour);
        },

        offlineHourClass(hour) {
            if (this.isHourPassedForForm(hour)) {
                return 'bg-[#ECEEEB] border-[#DCE1DB] text-[#9AA69F] cursor-not-allowed line-through opacity-60';
            }
            if (this.isHourOccupiedForForm(hour)) {
                return 'bg-[#ECEEEB] border-[#DCE1DB] text-[#9AA69F] cursor-not-allowed opacity-60';
            }
            return this.offlineForm.selectedHours.includes(hour)
                ? 'bg-[#0B2B1A] border-[#D9A736] text-[#E8BC52]'
                : 'bg-[#F2F8F4] border-[#B4D8C1] text-[#114A2B] hover:bg-[#113D25] hover:text-white';
        },

        toggleOfflineHour(hour) {
            if (this.isHourUnavailableForForm(hour)) return;
            const current = this.offlineForm.selectedHours;
            if (current.includes(hour)) {
                this.offlineForm.selectedHours = current.filter(selectedHour => selectedHour !== hour);
                return;
            }

            const next = [...current, hour].sort((a, b) => a - b);
            for (let index = 1; index < next.length; index++) {
                if (next[index] - next[index - 1] > 1) {
                    this.offlineForm.selectedHours = [hour];
                    return;
                }
            }
            this.offlineForm.selectedHours = next;
            this.offlineError = '';
        },

        offlineTotal() {
            const court = this.courts.find(item => String(item.id) === String(this.offlineForm.courtId));
            return court ? court.pricePerHour * this.offlineForm.selectedHours.length : 0;
        },

        async submitOfflineBooking() {
            if (this.offlineForm.selectedHours.length === 0) {
                this.offlineError = 'Pilih minimal 1 slot jam bermain.';
                return;
            }
            if (this.offlineForm.selectedHours.some(hour => this.isHourUnavailableForForm(hour))) {
                this.offlineError = this.offlineForm.selectedHours.some(hour => this.isHourPassedForForm(hour))
                    ? 'Jam bermain yang dipilih sudah terlewat.'
                    : 'Sebagian atau seluruh slot jam yang dipilih sudah terisi.';
                return;
            }

            const sortedHours = [...this.offlineForm.selectedHours].sort((a, b) => a - b);
            this.submittingOffline = true;
            this.offlineError = '';

            try {
                const response = await fetch('{{ route('admin.schedule.offline') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        court_id: Number(this.offlineForm.courtId),
                        date: this.offlineForm.date,
                        start_hour: sortedHours[0],
                        end_hour: sortedHours[sortedHours.length - 1] + 1,
                        customer_name: this.offlineForm.customerName.trim(),
                        customer_phone: this.offlineForm.customerPhone.trim(),
                        payment_type: this.offlineForm.paymentType,
                    }),
                });
                const data = await response.json();

                if (!response.ok) {
                    this.offlineError = Object.values(data.errors || {})[0]?.[0]
                        || data.message
                        || 'Gagal menyimpan booking offline.';
                    return;
                }

                this.bookings.unshift(data.booking);
                this.offlineForm.selectedHours = [];
                this.offlineForm.customerName = '';
                this.offlineForm.customerPhone = '';
                this.successToast = data.message;
                window.setTimeout(() => { this.successToast = ''; }, 4000);
            } catch (error) {
                this.offlineError = 'Terjadi kesalahan koneksi.';
            } finally {
                this.submittingOffline = false;
            }
        },
    };
}
</script>
@endpush
