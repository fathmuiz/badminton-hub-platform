@extends('layouts.customer')

@section('title', 'Booking Lapangan — Hall GOR Badminton Lebah')

@section('content')
@php
    $activeCourts = collect($courts)->where('isActive', true)->values()->all();
    $bookingsJson = collect($bookings)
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
        today: '{{ $todayDate }}',
        currentHour: {{ $currentHour }}
    })">
    <p class="text-[#B8861E] text-xs uppercase tracking-[0.18em] mb-1" style="font-weight: 700;">Reservasi Lapangan</p>
    <h1 class="text-[#101D16] mb-1.5 tracking-tight" style="font-weight: 800; font-size: 1.75rem;">Pilih Jadwal &amp; Lapangan</h1>
    <p class="text-[#526158] text-sm mb-8">Pilih lapangan, tanggal, serta slot waktu berurutan yang tersedia (07.00 – 22.00 WIB).</p>

    @if($errors->any())
        <div class="bg-[#FDECEC] border border-[#F2BCBC] rounded-[3px] p-4 mb-6 text-[#A82828] text-sm space-y-1">
            @foreach($errors->all() as $err)
                <p>{{ $err }}</p>
            @endforeach
        </div>
    @endif

    {{-- Court selector --}}
    <div class="mb-8">
        <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
            <div>
                <label class="block text-[#101D16] text-xs uppercase tracking-wider" style="font-weight: 700;">Pilih Lapangan</label>
                <p class="text-[#718077] text-xs mt-1">Ketersediaan menyesuaikan tanggal yang dipilih.</p>
            </div>
            <span class="text-[#718077] text-xs">{{ count($activeCourts) }} lapangan aktif</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <template x-for="c in courts" :key="c.id">
                <button type="button" @click="selectCourt(c.id)"
                        :aria-pressed="selectedCourtId === c.id"
                        :class="selectedCourtId === c.id ? courtSelectedClass(c) : 'border-[#DCE1DB] hover:border-[#AAB7AE] hover:-translate-y-0.5'"
                        class="group w-full overflow-hidden rounded-xl border-2 bg-white text-left shadow-sm transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D9A736] focus-visible:ring-offset-2">
                    <div class="relative aspect-video overflow-hidden rounded-t-[10px] bg-[#10221A]">
                        <img :src="c.image" :alt="'Ilustrasi ' + c.name"
                             x-on:error="$event.target.onerror = null; $event.target.src = c.fallbackImage"
                             class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />
                        <div class="absolute inset-0 bg-linear-to-t from-black/65 via-black/5 to-black/15"></div>

                        <div class="absolute right-3 top-3 rounded-full border px-2.5 py-1 text-[10px] uppercase tracking-wide backdrop-blur-sm"
                             :class="availabilityBadgeClass(c.id)" style="font-weight: 700;"
                             x-text="availabilityLabel(c.id)"></div>
                        <div class="absolute bottom-3 left-3 flex items-center gap-1.5 text-[10px] uppercase tracking-[0.14em] text-white/90" style="font-weight: 700;">
                            <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                            <span>Karpet vinyl · Indoor</span>
                        </div>
                    </div>
                    <div class="p-4">
                        <div class="flex min-h-7 items-start justify-between gap-2">
                            <h2 class="text-[#101D16] text-base leading-tight" style="font-weight: 800;" x-text="c.name"></h2>
                            <span x-show="selectedCourtId === c.id" x-cloak
                                  class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-1 text-[10px] uppercase tracking-wide text-white"
                                  :class="courtSelectedBadgeClass(c)" style="font-weight: 800;">
                                <svg viewBox="0 0 20 20" fill="none" class="h-3.5 w-3.5" aria-hidden="true">
                                    <path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                Dipilih
                            </span>
                        </div>
                        <p class="mt-2 min-h-10 text-xs leading-relaxed text-[#647168] line-clamp-2" x-text="shortDescription(c)"></p>
                        <div class="mt-4 flex items-end justify-between border-t border-[#EEF1EC] pt-3">
                            <span class="text-[10px] uppercase tracking-wider text-[#718077]" style="font-weight: 700;">Tarif sewa</span>
                            <span class="text-[#0B2B1A] text-sm tabular-nums" style="font-weight: 800;"
                                  x-text="window.formatRupiah(c.pricePerHour) + ' / jam'"></span>
                        </div>
                    </div>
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
            ['color' => 'bg-[#FDECEC] border border-[#E4AAAA]', 'label' => 'Sudah Dipesan'],
            ['color' => 'bg-[#ECEEEB] border border-[#CFD6CE]', 'label' => 'Jam Sudah Lewat'],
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
                        :disabled="!currentCourt() || isBooked(hour) || isPassed(hour)"
                        :class="isBooked(hour)
                            ? 'bg-[#FDECEC] border-[#E4AAAA] text-[#A82828] cursor-not-allowed'
                            : (isPassed(hour)
                                ? 'bg-[#ECEEEB] border-[#CFD6CE] text-[#9AA69F] cursor-not-allowed'
                                : (selectedSlots.includes(hour)
                                    ? 'bg-[#0B2B1A] border-[#D9A736] text-[#E8BC52]'
                                    : 'bg-[#F2F8F4] text-[#114A2B] border-[#B4D8C1] hover:bg-[#113D25] hover:text-white hover:border-[#113D25]'))"
                        class="py-3 rounded-[3px] text-sm tabular-nums transition-colors border"
                        style="font-weight: 700;">
                    <span class="block" x-text="window.formatHour(hour)"></span>
                    <span x-show="isBooked(hour)" x-cloak class="block mt-1 text-[9px] uppercase tracking-wide">Sudah dipesan</span>
                    <span x-show="isPassed(hour) && !isBooked(hour)" x-cloak class="block mt-1 text-[9px] uppercase tracking-wide">Jam sudah lewat</span>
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
function bookingScheduler({ courts, bookings, timeSlots, today, currentHour }) {
    return {
        courts,
        bookings,
        timeSlots,
        today,
        currentHour,
        selectedCourtId: courts[0]?.id || '',
        selectedDate: today,
        selectedSlots: [],

        courtSelectedClass(court) {
            return {
                merah: 'border-red-600 ring-4 ring-red-500/20 shadow-md shadow-red-950/10',
                hijau: 'border-green-700 ring-4 ring-green-600/20 shadow-md shadow-green-950/10',
                biru: 'border-blue-600 ring-4 ring-blue-500/20 shadow-md shadow-blue-950/10',
            }[court.color] || 'border-[#0B2B1A] ring-4 ring-[#0B2B1A]/15 shadow-md';
        },

        courtSelectedBadgeClass(court) {
            return {
                merah: 'bg-red-600',
                hijau: 'bg-green-700',
                biru: 'bg-blue-600',
            }[court.color] || 'bg-[#0B2B1A]';
        },


        courtColorLabel(court) {
            return {
                merah: 'Lapangan Merah',
                hijau: 'Lapangan Hijau',
                biru: 'Lapangan Biru',
            }[court.color] || court.name;
        },

        shortDescription(court) {
            return court.description || `Karpet vinyl ${this.courtColorLabel(court).replace('Lapangan ', '').toLowerCase()} untuk permainan indoor.`;
        },

        availabilityBadgeClass(courtId) {
            return this.availableSlotsFor(courtId) > 0
                ? 'border-emerald-200/80 bg-emerald-50/95 text-emerald-800'
                : 'border-red-200/80 bg-red-50/95 text-red-800';
        },

        availabilityLabel(courtId) {
            const availableSlots = this.availableSlotsFor(courtId);
            return availableSlots > 0 ? `Tersedia · ${availableSlots} slot` : 'Penuh';
        },

        availableSlotsFor(courtId) {
            return this.timeSlots.filter(hour => {
                const isLocked = this.bookings.some(booking =>
                    booking.courtId === courtId
                    && booking.date === this.selectedDate
                    && hour >= booking.startHour
                    && hour < booking.endHour
                );
                const isPast = this.selectedDate === this.today && hour <= this.currentHour;

                return !isLocked && !isPast;
            }).length;
        },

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
            return this.bookedSlots().includes(hour);
        },

        isPassed(hour) {
            return this.selectedDate === this.today && hour <= this.currentHour;
        },

        toggleSlot(hour) {
            if (!this.currentCourt() || this.isBooked(hour) || this.isPassed(hour)) return;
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
