@extends('layouts.customer')

@section('title', 'Dashboard Pelanggan — Hall GOR Badminton Lebah')

@section('content')
@php
    $myCollection = collect($myBookings);
    $activeStatuses = ['dikonfirmasi', 'menunggu_verifikasi', 'menunggu_pembayaran'];
    $activeBookings = $myCollection->whereIn('status', $activeStatuses)->values();
    $recentBookings = $myCollection->take(4)->values();

    $nextBooking = $myCollection->first(fn($b) => $b['status'] === 'dikonfirmasi' && $b['date'] >= $todayDate);
    $pendingPayment = $myCollection->first(fn($b) => $b['status'] === 'menunggu_pembayaran');
    $dpBalanceBooking = $myCollection->first(fn($b) => ($b['paymentStatus'] ?? '') === 'dp' && $b['status'] === 'dikonfirmasi' && ($b['remainingAmount'] ?? 0) > 0);
    $firstName = explode(' ', $currentUser['name'] ?? 'Andi')[0];
@endphp

<div>
    <div class="mb-8">
        <p class="text-[#B8861E] text-xs uppercase tracking-[0.18em] mb-1" style="font-weight: 700;">Dashboard Pelanggan</p>
        <h1 class="text-[#101D16] tracking-tight" style="font-weight: 800; font-size: 1.75rem;">
            Halo, {{ $firstName }}
        </h1>
        <p class="text-[#526158] text-sm mt-1">Pantau jadwal aktif, status DP/pelunasan, dan pesan lapangan dengan cepat.</p>
    </div>

    {{-- Alert: Tagihan Belum Bayar --}}
    @if($pendingPayment)
        <div class="bg-[#FEF6E0] border border-[#E8C872] border-l-4 border-l-[#D9A736] rounded-[3px] p-4 mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-[#0B2B1A] rounded-[2px] flex items-center justify-center flex-shrink-0">
                    <x-icon name="clock" class="w-4 h-4 text-[#E8BC52]" />
                </div>
                <div>
                    <p class="text-[#0B2B1A] text-sm" style="font-weight: 700;">Tagihan Belum Dibayar ({{ $pendingPayment['code'] }})</p>
                    <p class="text-[#7A5912] text-xs tabular-nums">
                        {{ $pendingPayment['courtName'] }} • {{ \App\Services\DummyDataService::formatDateIndo($pendingPayment['date']) }} • Total {{ \App\Services\DummyDataService::formatCurrency($pendingPayment['totalPrice']) }}
                    </p>
                </div>
            </div>
            <a href="{{ route('customer.payment', $pendingPayment['id']) }}"
               class="bg-[#0B2B1A] text-[#F6EBD0] px-4 py-2 rounded-[3px] text-xs uppercase tracking-wider hover:bg-[#14452B] transition-colors flex-shrink-0 text-center"
               style="font-weight: 700;">
                Bayar Sekarang
            </a>
        </div>
    @endif

    {{-- Alert: Sisa Pelunasan DP --}}
    @if($dpBalanceBooking)
        <div class="bg-white border border-[#DCE1DB] border-l-4 border-l-[#113D25] rounded-[3px] p-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-[#EEF1EC] border border-[#DCE1DB] rounded-[2px] flex items-center justify-center flex-shrink-0">
                    <x-icon name="credit-card" class="w-4 h-4 text-[#113D25]" />
                </div>
                <div>
                    <p class="text-[#101D16] text-sm" style="font-weight: 700;">Info Pelunasan DP ({{ $dpBalanceBooking['code'] }})</p>
                    <p class="text-[#526158] text-xs tabular-nums">
                        Sudah dibayar DP {{ \App\Services\DummyDataService::formatCurrency($dpBalanceBooking['paidAmount']) }} • Sisa pelunasan di lokasi: <strong class="text-[#9A6E12]">{{ \App\Services\DummyDataService::formatCurrency($dpBalanceBooking['remainingAmount']) }}</strong>
                    </p>
                </div>
            </div>
            <a href="{{ route('customer.history.detail', $dpBalanceBooking['id']) }}"
               class="px-4 py-2 border border-[#CFD6CE] text-[#101D16] rounded-[3px] text-xs uppercase tracking-wider hover:border-[#113D25] transition-colors flex-shrink-0 text-center"
               style="font-weight: 700;">
                Lihat Rincian
            </a>
        </div>
    @endif

    {{-- Next booking --}}
    @if($nextBooking)
        <div class="bg-[#0B2B1A] border border-[#D9A736]/35 rounded-[3px] p-6 text-white mb-8">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
                <p class="text-[#E8BC52] text-xs uppercase tracking-[0.16em]" style="font-weight: 700;">Booking Aktif Terdekat</p>
                <span class="text-xs font-mono text-[#B9C8BF]">{{ $nextBooking['code'] }}</span>
            </div>
            <h2 style="font-weight: 800; font-size: 1.35rem;" class="text-[#F6EBD0]">{{ $nextBooking['courtName'] }}</h2>
            <div class="mt-3 flex flex-wrap gap-x-6 gap-y-1.5">
                <div class="flex items-center gap-2 text-[#DCE5DF] text-sm">
                    <x-icon name="calendar" class="w-4 h-4 text-[#D9A736]" />
                    {{ \App\Services\DummyDataService::formatDateIndo($nextBooking['date']) }}
                </div>
                <div class="flex items-center gap-2 text-[#DCE5DF] text-sm tabular-nums">
                    <x-icon name="clock" class="w-4 h-4 text-[#D9A736]" />
                    {{ \App\Services\DummyDataService::formatTime($nextBooking['startHour']) }} – {{ \App\Services\DummyDataService::formatTime($nextBooking['endHour']) }} WIB
                </div>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <div class="inline-flex items-center gap-1.5 bg-[#D9A736] text-[#0B2B1A] px-3 py-1 rounded-[2px] text-xs uppercase tracking-wider" style="font-weight: 800;">
                    <x-icon name="check-circle" class="w-3.5 h-3.5" />Dikonfirmasi
                </div>
                <x-status-badge type="payment" :status="$nextBooking['paymentStatus'] ?? 'lunas'" />
            </div>
        </div>
    @else
        <div class="bg-white border border-[#DCE1DB] border-l-4 border-l-[#113D25] rounded-[3px] p-5 mb-8">
            <p class="text-[#101D16] text-sm">Belum ada jadwal aktif yang dikonfirmasi. Pesan lapangan untuk sesi bermain Anda berikutnya.</p>
        </div>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 bg-white border border-[#DCE1DB] rounded-[3px] divide-x divide-y md:divide-y-0 divide-[#DCE1DB] mb-8">
        @foreach([
            ['label' => 'Total Booking', 'value' => $myCollection->count(), 'color' => '#0B2B1A'],
            ['label' => 'Aktif', 'value' => $activeBookings->count(), 'color' => '#166534'],
            ['label' => 'Selesai', 'value' => $myCollection->where('status', 'selesai')->count(), 'color' => '#526158'],
            ['label' => 'Dibatalkan', 'value' => $myCollection->where('status', 'dibatalkan')->count(), 'color' => '#A82828'],
        ] as $stat)
            <div class="p-5">
                <p class="text-[#526158] text-xs uppercase tracking-wider mb-1" style="font-weight: 600;">{{ $stat['label'] }}</p>
                <p class="tabular-nums" style="color: {{ $stat['color'] }}; font-weight: 800; font-size: 1.75rem;">{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Quick action --}}
    <a href="{{ route('customer.booking') }}"
       class="flex items-center justify-between w-full bg-[#D9A736] text-[#0B2B1A] px-6 py-4 rounded-[3px] border border-[#B8861E] hover:bg-[#E8BC52] transition-colors mb-8 group">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 bg-[#0B2B1A] rounded-[2px] flex items-center justify-center flex-shrink-0">
                <x-icon name="plus" class="w-5 h-5 text-[#E8BC52]" />
            </div>
            <div>
                <p style="font-weight: 800;" class="uppercase tracking-wide text-sm">Booking Lapangan Baru</p>
                <p class="text-[#3E2D07] text-xs mt-0.5">Pilih lapangan, slot jam 07.00–22.00 WIB, dan pilih bayar DP 50% atau Lunas.</p>
            </div>
        </div>
        <x-icon name="chevron-right" class="w-5 h-5" />
    </a>

    {{-- Recent bookings --}}
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-[#101D16]" style="font-weight: 700;">Booking Terakhir</h2>
            <a href="{{ route('customer.history') }}" class="text-[#113D25] text-sm flex items-center gap-1 hover:underline" style="font-weight: 600;">
                Lihat Semua <x-icon name="chevron-right" class="w-4 h-4" />
            </a>
        </div>

        @if($recentBookings->isEmpty())
            <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-10 text-center">
                <x-icon name="trending-up" class="w-10 h-10 text-[#CBD2C9] mx-auto mb-3" />
                <p class="text-[#526158] text-sm">Belum ada riwayat booking</p>
            </div>
        @else
            <div class="bg-white border border-[#DCE1DB] rounded-[3px] divide-y divide-[#ECEEEB]">
                @foreach($recentBookings as $booking)
                    <a href="{{ route('customer.history.detail', $booking['id']) }}"
                       class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#FAFAF8] transition-colors group">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 bg-[#EEF1EC] border border-[#DCE1DB] rounded-[2px] flex items-center justify-center flex-shrink-0">
                                <x-icon name="calendar" class="w-4 h-4 text-[#113D25]" />
                            </div>
                            <div>
                                <p style="font-weight: 700;" class="text-[#101D16] text-sm">{{ $booking['courtName'] }} <span class="font-mono text-xs font-normal text-[#526158]">• {{ $booking['code'] }}</span></p>
                                <p class="text-[#526158] text-xs tabular-nums">
                                    {{ \App\Services\DummyDataService::formatDateIndo($booking['date']) }} • {{ \App\Services\DummyDataService::formatTime($booking['startHour']) }}–{{ \App\Services\DummyDataService::formatTime($booking['endHour']) }} WIB
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <x-status-badge type="payment" :status="$booking['paymentStatus'] ?? 'belum_bayar'" />
                            <x-status-badge type="booking" :status="$booking['status']" />
                            <x-icon name="chevron-right" class="w-4 h-4 text-[#8A988F]" />
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
