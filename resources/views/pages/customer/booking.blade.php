@extends('layouts.customer')

@section('title', 'Booking Lapangan — Hall GOR Badminton Lebah')

@section('content')
@php
    $activeCourts = collect($courts)->where('isActive', true)->values()->all();
    $bookingsJson = collect($bookings)
        ->where('status', '!=', 'dibatalkan')
        ->map(fn($b) => [
            'courtId' => $b['courtId'],
            'date' => $b['date'],
            'startHour' => (int) $b['startHour'],
            'endHour' => (int) $b['endHour'],
        ])
        ->values()
        ->all();
@endphp

<div x-data="bookingScheduler({
        courts: @js($activeCourts),
        bookings: @js($bookingsJson),
        timeSlots: @js($timeSlots),
        today: '{{ $todayDate }}'
    })">
    <p class="text-[#B8861E] text-xs uppercase tracking-[0.18em] mb-1" style="font-weight: 700;">Reservasi Lapangan</p>
    <h1 class="text-[#101D16] mb-1.5 tracking-tight" style="font-weight: 800; font-size: 1.75rem;">Pilih Jadwal &amp; Lapangan</h1>
    <p class="text-[#526158] text-sm mb-8">Pilih lapangan, tanggal, serta slot waktu berurutan yang tersedia (07.00 – 22.00 WIB).</p>

    {{-- Court selector --}}
    <div class="mb-6">
        <label class="block text-[#101D16] mb-2.5 text-xs uppercase tracking-wider" style="font-weight: 700;">Pilih Lapangan</label>
        <div class="flex flex-wrap gap-2">
            <template x-for="c in courts" :key="c.id">
                <button type="button" @click="selectCourt(c.id)"
                        :class="selectedCourtId === c.id ? 'border-[#0B2B1A] bg-[#0B2B1A] text-[#F6EBD0]' : 'border-[#CFD6CE] bg-white text-[#101D16] hover:border-[#113D25]'"
                        class="flex items-center gap-3 px-4 py-2.5 rounded-[3px] border transition-colors text-sm">
                    <span style="font-weight: 700;" x-text="c.name"></span>
                    <span class="text-xs tabular-nums"
                          :class="selectedCourtId === c.id ? 'text-[#E8BC52]' : 'text-[#526158]'"
                          x-text="window.formatRupiah(c.pricePerHour) + '/jam'"></span>
                </button>
            </template>
        </div>
        <p x-show="courts.length === 0" x-cloak class="text-sm text-[#A82828] mt-2">Saat ini tidak ada lapangan yang aktif untuk dipesan.</p>
    </div>

    {{-- Date selector --}}
    <div class="mb-6">
        <label class="block text-[#101D16] mb-2.5 text-xs uppercase tracking-wider" style="font-weight: 700;">Pilih Tanggal</label>
        <div class="flex items-center gap-2">
            <button type="button" @click="prevDay()" :disabled="selectedDate <= today"
                    class="p-2.5 rounded-[3px] border border-[#CFD6CE] bg-white hover:border-[#113D25] disabled:opacity-30 disabled:cursor-not-allowed transition-colors">
                <x-icon name="chevron-left" class="w-4 h-4 text-[#101D16]" />
            </button>
            <div class="flex items-center gap-2 bg-white border border-[#CFD6CE] rounded-[3px] px-4 py-2">
                <x-icon name="calendar" class="w-4 h-4 text-[#113D25]" />
                <input type="date" x-model="selectedDate" :min="today" @change="selectedSlots = []"
                       class="outline-none bg-transparent text-[#101D16] text-sm tabular-nums" />
            </div>
            <button type="button" @click="nextDay()"
                    class="p-2.5 rounded-[3px] border border-[#CFD6CE] bg-white hover:border-[#113D25] transition-colors">
                <x-icon name="chevron-right" class="w-4 h-4 text-[#101D16]" />
            </button>
        </div>
    </div>

    {{-- Legend --}}
    <div class="flex flex-wrap gap-5 mb-4">
        @foreach([
            ['color' => 'bg-[#E7F3EC] border border-[#16803C]', 'label' => 'Tersedia'],
            ['color' => 'bg-[#0B2B1A] border border-[#D9A736]', 'label' => 'Dipilih'],
            ['color' => 'bg-[#E4E7E1] border border-[#CFD6CE]', 'label' => 'Terisi'],
        ] as $l)
            <div class="flex items-center gap-2 text-xs uppercase tracking-wider" style="font-weight: 600;">
                <div class="w-3.5 h-3.5 rounded-[2px] {{ $l['color'] }}"></div>
                <span class="text-[#526158]">{{ $l['label'] }}</span>
            </div>
        @endforeach
    </div>

    {{-- Slots grid --}}
    <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-6">
        <div class="flex items-center justify-between flex-wrap gap-2 mb-4">
            <div class="flex items-center gap-2">
                <h3 class="text-[#101D16] text-xs uppercase tracking-wider" style="font-weight: 700;">Slot Waktu (07.00 – 22.00 WIB)</h3>
                <x-icon name="info" class="w-4 h-4 text-[#8A988F]" />
            </div>
            <span class="text-xs text-[#526158]">Klik jam berurutan untuk durasi lebih dari 1 jam</span>
        </div>

        <div class="grid grid-cols-4 sm:grid-cols-6 md:grid-cols-8 gap-2">
            <template x-for="hour in timeSlots" :key="hour">
                <button type="button"
                        @click="toggleSlot(hour)"
                        :disabled="isBooked(hour)"
                        :class="isBooked(hour)
                            ? 'bg-[#ECEEEB] border-[#DCE1DB] text-[#9AA69F] cursor-not-allowed line-through'
                            : (selectedSlots.includes(hour)
                                ? 'bg-[#0B2B1A] border-[#D9A736] text-[#E8BC52]'
                                : 'bg-[#F2F8F4] text-[#114A2B] border-[#B4D8C1] hover:bg-[#113D25] hover:text-white hover:border-[#113D25]')"
                        class="py-3 rounded-[3px] text-sm tabular-nums transition-colors border"
                        style="font-weight: 700;"
                        x-text="window.formatHour(hour)">
                </button>
            </template>
        </div>

        <div x-show="bookedSlots().length === timeSlots.length" x-cloak class="mt-4 text-center text-[#526158] text-sm">
            Semua slot sudah terisi untuk tanggal ini.
        </div>
    </div>

    {{-- Summary --}}
    <div x-show="selectedSlots.length > 0 && currentCourt()" x-cloak
         class="bg-white rounded-[3px] p-6 border-2 border-[#0B2B1A]">
        <h3 class="text-[#101D16] mb-4 uppercase text-xs tracking-wider" style="font-weight: 800;">Ringkasan Booking</h3>
        <div class="space-y-3 mb-5 text-sm">
            <div class="flex justify-between">
                <span class="text-[#526158]">Lapangan</span>
                <span style="font-weight: 600;" class="text-[#101D16]" x-text="currentCourt()?.name"></span>
            </div>
            <div class="flex justify-between">
                <span class="text-[#526158]">Tanggal</span>
                <span style="font-weight: 600;" class="text-[#101D16] tabular-nums" x-text="formattedDate()"></span>
            </div>
            <div class="flex justify-between">
                <span class="text-[#526158]">Jam</span>
                <span style="font-weight: 600;" class="text-[#101D16] tabular-nums" x-text="jamRange()"></span>
            </div>
            <div class="flex justify-between">
                <span class="text-[#526158]">Durasi</span>
                <span style="font-weight: 600;" class="text-[#101D16] tabular-nums" x-text="selectedSlots.length + ' jam'"></span>
            </div>
            <hr class="border-[#ECEEEB]" />
            <div class="flex justify-between items-baseline">
                <span style="font-weight: 700;" class="text-[#101D16]">Total Pembayaran</span>
                <span class="tabular-nums text-[#0B2B1A]" style="font-weight: 800; font-size: 1.2rem;" x-text="window.formatRupiah(totalPrice())"></span>
            </div>
            <div class="flex justify-between items-baseline text-xs text-[#526158]">
                <span>Opsi DP 50% (tersedia di langkah berikutnya)</span>
                <span class="tabular-nums font-semibold text-[#9A6E12]" x-text="window.formatRupiah(Math.round(totalPrice() * 0.5))"></span>
            </div>
        </div>

        <form method="POST" action="{{ route('customer.booking.store') }}">
            @csrf
            <input type="hidden" name="court_id" :value="selectedCourtId">
            <input type="hidden" name="date" :value="selectedDate">
            <input type="hidden" name="start_hour" :value="sortedSlots()[0] ?? 7">
            <input type="hidden" name="end_hour" :value="(sortedSlots()[sortedSlots().length - 1] ?? 7) + 1">
            <button type="submit"
                    class="w-full bg-[#D9A736] text-[#0B2B1A] py-3.5 rounded-[3px] hover:bg-[#E8BC52] transition-colors text-sm uppercase tracking-wide"
                    style="font-weight: 800;">
                Lanjut ke Pembayaran
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function bookingScheduler({ courts, bookings, timeSlots, today }) {
    return {
        courts,
        bookings,
        timeSlots,
        today,
        selectedCourtId: courts[0]?.id || '',
        selectedDate: today,
        selectedSlots: [],

        currentCourt() {
            return this.courts.find(c => c.id === this.selectedCourtId) || null;
        },

        selectCourt(id) {
            this.selectedCourtId = id;
            this.selectedSlots = [];
        },

        bookedSlots() {
            const booked = [];
            this.bookings.forEach(b => {
                if (b.courtId === this.selectedCourtId && b.date === this.selectedDate) {
                    for (let h = b.startHour; h < b.endHour; h++) {
                        booked.push(h);
                    }
                }
            });
            return booked;
        },

        isBooked(hour) {
            return !this.currentCourt() || this.bookedSlots().includes(hour);
        },

        toggleSlot(hour) {
            if (this.isBooked(hour)) return;
            if (this.selectedSlots.includes(hour)) {
                const remaining = this.selectedSlots.filter(h => h !== hour).sort((a, b) => a - b);
                // Keep contiguous check when removing from middle
                for (let i = 1; i < remaining.length; i++) {
                    if (remaining[i] - remaining[i - 1] > 1) {
                        this.selectedSlots = [];
                        return;
                    }
                }
                this.selectedSlots = remaining;
                return;
            }
            const next = [...this.selectedSlots, hour].sort((a, b) => a - b);
            for (let i = 1; i < next.length; i++) {
                if (next[i] - next[i - 1] > 1) {
                    this.selectedSlots = [hour];
                    return;
                }
            }
            this.selectedSlots = next;
        },

        addDays(dateStr, days) {
            const [y, m, d] = dateStr.split('-').map(Number);
            const dt = new Date(y, m - 1, d + days);
            const yr = dt.getFullYear();
            const mo = String(dt.getMonth() + 1).padStart(2, '0');
            const da = String(dt.getDate()).padStart(2, '0');
            return `${yr}-${mo}-${da}`;
        },

        prevDay() {
            const prev = this.addDays(this.selectedDate, -1);
            if (prev >= this.today) {
                this.selectedDate = prev;
                this.selectedSlots = [];
            }
        },

        nextDay() {
            this.selectedDate = this.addDays(this.selectedDate, 1);
            this.selectedSlots = [];
        },

        sortedSlots() {
            return [...this.selectedSlots].sort((a, b) => a - b);
        },

        jamRange() {
            const s = this.sortedSlots();
            if (!s.length) return '-';
            return `${window.formatHour(s[0])} – ${window.formatHour(s[s.length - 1] + 1)} WIB`;
        },

        formattedDate() {
            if (!this.selectedDate) return '';
            return new Date(this.selectedDate + 'T00:00:00').toLocaleDateString('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        },

        totalPrice() {
            const c = this.currentCourt();
            return c ? c.pricePerHour * this.selectedSlots.length : 0;
        }
    };
}
</script>
@endpush
