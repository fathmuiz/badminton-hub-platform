@extends('layouts.customer')

@section('title', 'Riwayat Booking — Hall GOR Badminton Lebah')

@section('content')
@php
    $myCollection = collect($myBookings);
    $activeStatuses = ['menunggu_pembayaran', 'menunggu_verifikasi', 'dikonfirmasi'];
    $activeBookings = $myCollection->whereIn('status', $activeStatuses)->values();
    $historyBookings = $myCollection->whereIn('status', ['selesai', 'dibatalkan'])->values();
@endphp

<div x-data="{ activeTab: 'aktif', cancelBookingPublicId: null, cancelCode: '' }">
    <p class="text-[#B8861E] text-xs uppercase tracking-[0.18em] mb-1" style="font-weight: 700;">Status &amp; Riwayat</p>
    <h1 class="text-[#101D16] mb-1.5 tracking-tight" style="font-weight: 800; font-size: 1.75rem;">Booking Saya</h1>
    <p class="text-[#526158] mb-6 text-sm">Pantau status pembayaran reservasi aktif dan riwayat bermain Anda.</p>

    @if(session('success_message'))
        <div class="bg-[#E7F3EC] border border-[#B4D8C1] rounded-[3px] p-4 mb-6 text-[#114A2B] text-sm flex items-center gap-2">
            <x-icon name="check-circle" class="w-4 h-4 flex-shrink-0" />
            <span>{{ session('success_message') }}</span>
        </div>
    @endif

    <div class="inline-flex border border-[#CFD6CE] bg-white rounded-[3px] p-0.5 mb-6">
        <button type="button" @click="activeTab = 'aktif'"
                :class="activeTab === 'aktif' ? 'bg-[#0B2B1A] text-[#F6EBD0]' : 'text-[#526158] hover:text-[#101D16]'"
                class="px-5 py-2 rounded-[2px] text-sm transition-colors"
                :style="{ fontWeight: activeTab === 'aktif' ? 700 : 500 }">
            Aktif ({{ $activeBookings->count() }})
        </button>
        <button type="button" @click="activeTab = 'riwayat'"
                :class="activeTab === 'riwayat' ? 'bg-[#0B2B1A] text-[#F6EBD0]' : 'text-[#526158] hover:text-[#101D16]'"
                class="px-5 py-2 rounded-[2px] text-sm transition-colors"
                :style="{ fontWeight: activeTab === 'riwayat' ? 700 : 500 }">
            Riwayat ({{ $historyBookings->count() }})
        </button>
    </div>

    {{-- Tab Aktif --}}
    <div x-show="activeTab === 'aktif'">
        @if($activeBookings->isEmpty())
            <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-12 text-center">
                <x-icon name="calendar" class="w-12 h-12 text-[#CBD2C9] mx-auto mb-4" />
                <h3 class="text-[#526158] mb-2" style="font-weight: 600;">Tidak ada booking aktif</h3>
                <a href="{{ route('customer.booking') }}" class="inline-block bg-[#0B2B1A] text-[#F6EBD0] px-6 py-3 rounded-[3px] hover:bg-[#14452B] transition-colors text-xs uppercase tracking-wider mt-4" style="font-weight: 700;">
                    Booking Sekarang
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach($activeBookings as $booking)
                    <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-5 hover:border-[#113D25] transition-colors">
                        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                            <div>
                                <p class="text-[#526158] text-xs font-mono mb-1">{{ $booking['code'] }}</p>
                                <h3 style="font-weight: 700;" class="text-[#101D16]">{{ $booking['courtName'] }}</h3>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-status-badge type="payment" :status="$booking['paymentStatus'] ?? 'belum_bayar'" />
                                <x-status-badge type="booking" :status="$booking['status']" />
                            </div>
                        </div>

                        @if($booking['status'] === 'menunggu_pembayaran' && ($booking['holdExpiresAtCarbon'] ?? null))
                            <x-payment-countdown :expires-at="$booking['holdExpiresAtCarbon']" class="mb-4" />
                        @endif

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4 text-sm pb-4 border-b border-[#ECEEEB]">
                            <div>
                                <p class="text-[#526158] text-xs">Tanggal</p>
                                <p class="text-[#101D16]" style="font-weight: 600;">{{ \App\Services\GorService::formatDateIndo($booking['date']) }}</p>
                            </div>
                            <div>
                                <p class="text-[#526158] text-xs">Jam</p>
                                <p class="text-[#101D16] tabular-nums" style="font-weight: 600;">
                                    {{ \App\Services\GorService::formatTime($booking['startHour']) }} – {{ \App\Services\GorService::formatTime($booking['endHour']) }} WIB
                                </p>
                            </div>
                            <div>
                                <p class="text-[#526158] text-xs">Total Harga</p>
                                <p class="text-[#0B2B1A] tabular-nums" style="font-weight: 800;">{{ \App\Services\GorService::formatCurrency($booking['totalPrice']) }}</p>
                            </div>
                            <div>
                                <p class="text-[#526158] text-xs">Sudah Dibayar / Sisa</p>
                                <p class="text-[#101D16] text-xs tabular-nums mt-0.5" style="font-weight: 600;">
                                    {{ \App\Services\GorService::formatCurrency($booking['paidAmount'] ?? 0) }}
                                    @if(($booking['remainingAmount'] ?? 0) > 0)
                                        <span class="text-[#9A6E12]">(Sisa {{ \App\Services\GorService::formatCurrency($booking['remainingAmount']) }})</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <a href="{{ route('customer.history.detail', $booking['publicId']) }}" class="flex items-center gap-1 text-[#113D25] text-sm hover:underline" style="font-weight: 700;">
                                Detail <x-icon name="chevron-right" class="w-4 h-4" />
                            </a>
                            <a href="{{ route('customer.history.receipt', $booking['publicId']) }}" target="_blank" rel="noopener" class="flex items-center gap-1 text-[#113D25] text-sm hover:underline" style="font-weight: 700;">
                                Cetak / PDF <x-icon name="printer" class="w-4 h-4" />
                            </a>
                            @if($booking['status'] === 'menunggu_pembayaran')
                                <a href="{{ route('customer.payment', $booking['publicId']) }}"
                                   class="px-4 py-2 bg-[#D9A736] text-[#0B2B1A] text-xs uppercase tracking-wider rounded-[3px] hover:bg-[#E8BC52] transition-colors"
                                   style="font-weight: 800;">
                                    Bayar Sekarang
                                </a>
                                <button type="button"
                                        @click="cancelBookingPublicId = '{{ $booking['publicId'] }}'; cancelCode = '{{ $booking['code'] }}'"
                                        class="px-4 py-2 bg-[#FDECEC] border border-[#F2BCBC] text-[#A82828] text-xs uppercase tracking-wider rounded-[3px] hover:bg-[#FADADA] transition-colors"
                                        style="font-weight: 700;">
                                    Batalkan
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Tab Riwayat --}}
    <div x-show="activeTab === 'riwayat'" x-cloak>
        @if($historyBookings->isEmpty())
            <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-12 text-center">
                <x-icon name="calendar" class="w-12 h-12 text-[#CBD2C9] mx-auto mb-4" />
                <h3 class="text-[#526158] mb-2" style="font-weight: 600;">Belum ada riwayat booking</h3>
            </div>
        @else
            <div class="space-y-4">
                @foreach($historyBookings as $booking)
                    <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-5 hover:border-[#113D25] transition-colors">
                        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                            <div>
                                <p class="text-[#526158] text-xs font-mono mb-1">{{ $booking['code'] }}</p>
                                <h3 style="font-weight: 700;" class="text-[#101D16]">{{ $booking['courtName'] }}</h3>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-status-badge type="payment" :status="$booking['paymentStatus'] ?? 'belum_bayar'" />
                                <x-status-badge type="booking" :status="$booking['status']" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-4 text-sm pb-4 border-b border-[#ECEEEB]">
                            <div>
                                <p class="text-[#526158] text-xs">Tanggal</p>
                                <p class="text-[#101D16]" style="font-weight: 600;">{{ \App\Services\GorService::formatDateIndo($booking['date']) }}</p>
                            </div>
                            <div>
                                <p class="text-[#526158] text-xs">Jam</p>
                                <p class="text-[#101D16] tabular-nums" style="font-weight: 600;">
                                    {{ \App\Services\GorService::formatTime($booking['startHour']) }} – {{ \App\Services\GorService::formatTime($booking['endHour']) }} WIB
                                </p>
                            </div>
                            <div>
                                <p class="text-[#526158] text-xs">Total</p>
                                <p class="text-[#0B2B1A] tabular-nums" style="font-weight: 800;">{{ \App\Services\GorService::formatCurrency($booking['totalPrice']) }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <a href="{{ route('customer.history.detail', $booking['publicId']) }}" class="flex items-center gap-1 text-[#113D25] text-sm hover:underline" style="font-weight: 700;">
                                Detail <x-icon name="chevron-right" class="w-4 h-4" />
                            </a>
                            <a href="{{ route('customer.history.receipt', $booking['publicId']) }}" target="_blank" rel="noopener" class="flex items-center gap-1 text-[#113D25] text-sm hover:underline" style="font-weight: 700;">
                                Cetak / PDF <x-icon name="printer" class="w-4 h-4" />
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Modal Konfirmasi Batalkan Booking --}}
    <div x-show="cancelBookingPublicId !== null" x-cloak class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 max-w-sm w-full" @click.outside="cancelBookingPublicId = null">
            <div class="w-11 h-11 bg-[#FDECEC] border border-[#F2BCBC] rounded-[3px] flex items-center justify-center mx-auto mb-4">
                <x-icon name="x" class="w-5 h-5 text-[#A82828]" />
            </div>
            <h3 class="text-center text-[#101D16] mb-1" style="font-weight: 700;">Batalkan Booking?</h3>
            <p class="text-center text-xs font-mono text-[#526158] mb-2" x-text="cancelCode"></p>
            <p class="text-center text-[#526158] text-sm mb-6">Slot yang sudah dibatalkan akan kembali terbuka untuk pelanggan lain.</p>
            <div class="flex gap-2.5">
                <button type="button" @click="cancelBookingPublicId = null"
                        class="flex-1 py-2.5 border border-[#CFD6CE] rounded-[3px] text-[#101D16] hover:bg-[#F6F5F0] text-sm" style="font-weight: 600;">
                    Tidak
                </button>
                <form method="POST" :action="'/history/' + cancelBookingPublicId + '/cancel'" class="flex-1">
                    @csrf
                    <button type="submit"
                            class="w-full py-2.5 bg-[#A82828] text-white rounded-[3px] hover:bg-[#8E2020] text-sm" style="font-weight: 700;">
                        Ya, Batalkan
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
