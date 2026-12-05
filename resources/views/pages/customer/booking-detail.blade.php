@extends('layouts.customer')

@section('title', 'Detail Booking — Hall GOR Badminton Lebah')

@section('content')
<div class="max-w-2xl mx-auto">
    <a href="{{ route('customer.history') }}" class="inline-flex items-center gap-2 text-[#526158] hover:text-[#0B2B1A] mb-6 transition-colors text-sm">
        <x-icon name="arrow-left" class="w-4 h-4" />Kembali ke Riwayat
    </a>

    @if(session('success_message'))
        <div class="bg-[#E7F3EC] border border-[#B4D8C1] rounded-[3px] p-4 mb-5 text-[#114A2B] text-sm flex items-center gap-2">
            <x-icon name="check-circle" class="w-4 h-4 flex-shrink-0" />
            <span>{{ session('success_message') }}</span>
        </div>
    @endif

    @if(!$booking)
        <div class="text-center py-20 bg-white border border-[#DCE1DB] rounded-[3px]">
            <p class="text-[#526158]">Booking tidak ditemukan.</p>
            <a href="{{ route('customer.history') }}" class="text-[#113D25] mt-2 inline-block hover:underline text-sm" style="font-weight: 600;">Kembali ke Riwayat</a>
        </div>
    @else
        @php
            $statusOrder = ['menunggu_pembayaran', 'menunggu_verifikasi', 'dikonfirmasi', 'selesai'];
            $currentIndex = $booking['status'] === 'dibatalkan' ? -1 : array_search($booking['status'], $statusOrder, true);
            $timeline = [
                ['key' => 'dibuat', 'label' => 'Booking Dibuat', 'desc' => 'Reservasi berhasil dicatat oleh sistem'],
                ['key' => 'menunggu_pembayaran', 'label' => 'Menunggu Pembayaran', 'desc' => 'Pilih skema DP 50% / Lunas & transfer ke rekening Hall GOR Badminton Lebah'],
                ['key' => 'menunggu_verifikasi', 'label' => 'Bukti Dikirim', 'desc' => 'Menunggu verifikasi pembayaran oleh admin'],
                ['key' => 'dikonfirmasi', 'label' => 'Booking Dikonfirmasi', 'desc' => 'Pembayaran telah diverifikasi & jadwal terkunci'],
                ['key' => 'selesai', 'label' => 'Selesai', 'desc' => 'Sesi bermain telah selesai'],
            ];
            $paidAmount = (int) ($booking['paidAmount'] ?? 0);
            $remainingAmount = (int) ($booking['remainingAmount'] ?? 0);
        @endphp

        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <h1 style="font-weight: 800; font-size: 1.5rem;" class="text-[#101D16] tracking-tight">Detail Booking</h1>
            <div class="flex items-center gap-2">
                <x-status-badge type="payment" :status="$booking['paymentStatus'] ?? 'belum_bayar'" />
                <x-status-badge type="booking" :status="$booking['status']" />
            </div>
        </div>

        {{-- Info Booking & Rincian Nominal --}}
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5">
            <p class="text-[#526158] text-xs font-mono mb-2">{{ $booking['code'] }}</p>
            <h2 style="font-weight: 700; font-size: 1.15rem;" class="text-[#101D16] mb-5">{{ $booking['courtName'] }}</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
                <div class="flex items-start gap-3">
                    <x-icon name="calendar" class="w-4 h-4 text-[#113D25] mt-0.5 flex-shrink-0" />
                    <div>
                        <p class="text-[#526158] text-xs">Tanggal</p>
                        <p style="font-weight: 600;" class="text-[#101D16] text-sm">{{ \App\Services\DummyDataService::formatDateIndo($booking['date']) }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <x-icon name="clock" class="w-4 h-4 text-[#113D25] mt-0.5 flex-shrink-0" />
                    <div>
                        <p class="text-[#526158] text-xs">Waktu</p>
                        <p style="font-weight: 600;" class="text-[#101D16] text-sm tabular-nums">
                            {{ \App\Services\DummyDataService::formatTime($booking['startHour']) }} – {{ \App\Services\DummyDataService::formatTime($booking['endHour']) }} WIB
                        </p>
                    </div>
                </div>
            </div>

            {{-- Rincian Pembayaran (DP vs Lunas) --}}
            <div class="bg-[#F6F5F0] border border-[#DCE1DB] rounded-[3px] p-4 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-[#526158]">Total Harga Sewa</span>
                    <span class="text-[#101D16] tabular-nums" style="font-weight: 700;">{{ \App\Services\DummyDataService::formatCurrency($booking['totalPrice']) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#526158]">Nominal Sudah Dibayar ({{ ($booking['paymentScheme'] ?? 'lunas') === 'dp' ? 'DP 50%' : 'Lunas' }})</span>
                    <span class="text-[#114A2B] tabular-nums" style="font-weight: 700;">{{ \App\Services\DummyDataService::formatCurrency($paidAmount) }}</span>
                </div>
                <hr class="border-[#DCE1DB]" />
                <div class="flex justify-between items-baseline">
                    <span class="text-[#101D16]" style="font-weight: 700;">Sisa Tagihan (Pelunasan di Lokasi)</span>
                    <span class="tabular-nums {{ $remainingAmount > 0 ? 'text-[#9A6E12]' : 'text-[#114A2B]' }}" style="font-weight: 800; font-size: 1.05rem;">
                        {{ \App\Services\DummyDataService::formatCurrency($remainingAmount) }}
                    </span>
                </div>
            </div>

            @if(($booking['paymentStatus'] ?? '') === 'dp' && $remainingAmount > 0 && $booking['status'] !== 'dibatalkan')
                <div class="mt-4 bg-[#FEF6E0] border border-[#E8C872] rounded-[3px] p-3 text-xs text-[#7A5912] flex items-start gap-2">
                    <x-icon name="info" class="w-4 h-4 flex-shrink-0 mt-0.5 text-[#B8861E]" />
                    <span>Anda menggunakan skema <strong>DP 50%</strong>. Silakan lunasi sisa <strong>{{ \App\Services\DummyDataService::formatCurrency($remainingAmount) }}</strong> di kasir Hall GOR Badminton Lebah sebelum masuk lapangan.</span>
                </div>
            @endif

            @if(!empty($booking['adminNotes']))
                <div class="mt-4 bg-[#FEF6E0] border border-[#E8C872] rounded-[3px] p-3 text-sm text-[#7A5912]">
                    <p style="font-weight: 600;">Catatan Admin:</p>
                    <p>{{ $booking['adminNotes'] }}</p>
                </div>
            @endif
        </div>

        {{-- Timeline Status 5 Langkah --}}
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5">
            <h3 class="text-[#101D16] mb-5 text-xs uppercase tracking-wider" style="font-weight: 800;">Status Booking (5 Tahap)</h3>
            @if($booking['status'] === 'dibatalkan')
                <div class="flex items-center gap-3 p-4 bg-[#FDECEC] border border-[#F2BCBC] rounded-[3px]">
                    <x-icon name="x-circle" class="w-5 h-5 text-[#A82828] flex-shrink-0" />
                    <div>
                        <p class="text-[#A82828] text-sm" style="font-weight: 700;">Booking Dibatalkan</p>
                        @if(!empty($booking['adminNotes']))
                            <p class="text-[#8E2020] text-xs mt-0.5">{{ $booking['adminNotes'] }}</p>
                        @endif
                    </div>
                </div>
            @else
                <div class="space-y-0">
                    @foreach($timeline as $i => $step)
                        @php
                            $done = $step['key'] === 'dibuat'
                                ? true
                                : ($currentIndex !== false && array_search($step['key'], $statusOrder, true) <= $currentIndex);
                        @endphp
                        <div class="flex items-start gap-3">
                            <div class="flex flex-col items-center">
                                <div class="w-6 h-6 rounded-[2px] flex items-center justify-center flex-shrink-0 transition-colors {{ $done ? 'bg-[#113D25]' : 'bg-[#E4E7E1]' }}">
                                    @if($done)
                                        <x-icon name="check-circle" class="w-3.5 h-3.5 text-[#E8BC52]" />
                                    @else
                                        <div class="w-1.5 h-1.5 bg-[#8A988F]"></div>
                                    @endif
                                </div>
                                @if($i < count($timeline) - 1)
                                    <div class="w-0.5 h-7 {{ $done ? 'bg-[#113D25]' : 'bg-[#DCE1DB]' }}"></div>
                                @endif
                            </div>
                            <div class="pb-5 pt-0.5">
                                <p style="font-weight: {{ $done ? '700' : '500' }};" class="{{ $done ? 'text-[#101D16]' : 'text-[#8A988F]' }} text-sm">{{ $step['label'] }}</p>
                                <p class="text-[#526158] text-xs">{{ $step['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Preview Status Bukti Bayar --}}
        @if(!empty($booking['paymentProof']))
            <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5">
                <h3 class="text-[#101D16] mb-3 text-xs uppercase tracking-wider" style="font-weight: 800;">Bukti Pembayaran</h3>
                <div class="bg-[#E7F3EC] border border-[#B4D8C1] rounded-[3px] p-4 flex items-center gap-3 mb-4">
                    <x-icon name="check-circle" class="w-5 h-5 text-[#114A2B] flex-shrink-0" />
                    <div>
                        <p class="text-[#114A2B] text-sm" style="font-weight: 600;">Bukti pembayaran telah diunggah.</p>
                        @if(!empty($booking['paymentProofLabel']))
                            <p class="text-[#114A2B]/80 text-xs">{{ $booking['paymentProofLabel'] }}</p>
                        @endif
                    </div>
                </div>
                <div class="border border-[#DCE1DB] rounded-[3px] overflow-hidden bg-[#FAFAF8] p-2">
                    <img src="{{ asset(ltrim($booking['paymentProof'], '/')) }}" alt="Bukti Pembayaran" class="w-full max-h-56 object-contain rounded-[2px]" />
                </div>
            </div>
        @endif

        @if($booking['status'] === 'menunggu_pembayaran')
            <a href="{{ route('customer.payment', $booking['id']) }}"
               class="block w-full text-center bg-[#D9A736] text-[#0B2B1A] py-3.5 rounded-[3px] hover:bg-[#E8BC52] transition-colors text-sm uppercase tracking-wide"
               style="font-weight: 800;">
                Lanjutkan Pembayaran
            </a>
        @endif
    @endif
</div>
@endsection
