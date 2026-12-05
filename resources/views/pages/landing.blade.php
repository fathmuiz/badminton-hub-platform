@extends('layouts.app')

@section('title', 'Hall GOR Badminton Lebah — Booking Lapangan Badminton Ciledug')

@section('content')
@php
    $activeCourts = collect($courts)->values();
    $defaultPrice = $activeCourts->first()['pricePerHour'] ?? 80000;
@endphp
<div class="min-h-screen bg-[#F6F5F0] text-[#101D16]">
    {{-- Navbar --}}
    <nav class="fixed top-0 inset-x-0 z-50 bg-[#0B2B1A]/95 backdrop-blur-sm border-b border-[#D9A736]/25">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('landing') }}" class="flex items-center">
                <x-brand-logo variant="dark" size="sm" />
            </a>
            <div class="hidden md:flex items-center gap-8 text-sm text-[#DCE5DF]">
                <a href="#keunggulan" class="hover:text-[#E8BC52] transition-colors">Keunggulan</a>
                <a href="#lapangan" class="hover:text-[#E8BC52] transition-colors">Lapangan</a>
                <a href="#cara-booking" class="hover:text-[#E8BC52] transition-colors">Cara Booking</a>
                <a href="#kontak" class="hover:text-[#E8BC52] transition-colors">Lokasi</a>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('login') }}" class="text-[#F6EBD0] hover:text-[#E8BC52] transition-colors px-3.5 py-2 text-sm" style="font-weight: 500;">
                    Masuk
                </a>
                <a href="{{ route('register') }}" class="bg-[#D9A736] text-[#0B2B1A] px-4 py-2 rounded-[3px] hover:bg-[#E8BC52] transition-colors text-sm" style="font-weight: 700;">
                    Daftar Sekarang
                </a>
            </div>
        </div>
    </nav>

    {{-- Hero --}}
    <section class="relative min-h-[88vh] flex flex-col justify-between overflow-hidden pt-16 bg-[#071D11]">
        <img
            src="{{ asset('images/WhatsApp_Image_2026-12-03_at_16.44.52.jpeg') }}"
            alt="Hall GOR Badminton Lebah"
            class="absolute inset-0 w-full h-full object-cover object-center"
        />
        <div class="absolute inset-0 bg-gradient-to-r from-[#06180E]/92 via-[#0A2617]/78 to-[#0B2B1A]/40 pointer-events-none"></div>

        <div class="relative flex-1 flex items-center">
            <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-24">
                <div class="max-w-2xl">
                    <div class="inline-flex flex-row items-center gap-3 mb-6">
                        <span class="w-10 h-[2px] bg-[#D9A736]"></span>
                        <span class="text-[#E8BC52] text-xs uppercase tracking-[0.2em]" style="font-weight: 700;">
                            Hall GOR Badminton Lebah • Ciledug, Tangerang
                        </span>
                    </div>
                    <h1 class="text-white mb-6 leading-[1.1] tracking-tight" style="font-size: clamp(2.25rem, 4.8vw, 3.6rem); font-weight: 800;">
                        Booking Lapangan Badminton<br />
                        <span class="text-[#E8BC52]">Lebih Mudah &amp; Cepat</span>
                    </h1>
                    <p class="text-[#DCE5DF] mb-10 max-w-xl leading-relaxed" style="font-size: 1.05rem;">
                        Cek ketersediaan 3 lapangan karpet vinyl secara real-time, pilih jam bermain dari 07.00 hingga 22.00 WIB, dan pilih pembayaran DP 50% atau Lunas tanpa menunggu balas chat.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <a href="{{ route('register') }}"
                           class="inline-flex items-center justify-center gap-2.5 bg-[#D9A736] text-[#0B2B1A] px-7 py-3.5 rounded-[3px] hover:bg-[#E8BC52] transition-colors text-sm uppercase tracking-wide"
                           style="font-weight: 800;">
                            Booking Sekarang <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center justify-center gap-2 bg-[#0B2B1A]/75 text-[#F6EBD0] border border-[#D9A736]/45 px-7 py-3.5 rounded-[3px] hover:bg-[#113D25] hover:border-[#E8BC52] transition-colors text-sm uppercase tracking-wide"
                           style="font-weight: 600;">
                            Masuk ke Akun
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Grounded Architectural Stat Bar --}}
        <div class="relative bg-[#071D11]/90 border-t border-[#D9A736]/25">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-3 divide-x divide-white/10">
                    @foreach([
                        ['value' => count($courts) . ' Lapangan', 'label' => 'Karpet Vinyl Standar'],
                        ['value' => '07.00 – 22.00', 'label' => 'Jam Operasional WIB'],
                        ['value' => '1.200+ Sesi', 'label' => 'Booking Terkonfirmasi'],
                    ] as $s)
                        <div class="py-5 px-3 sm:px-6 first:pl-0">
                            <div class="text-[#E8BC52] tabular-nums" style="font-weight: 800; font-size: clamp(1rem, 2.2vw, 1.35rem);">{{ $s['value'] }}</div>
                            <div class="text-[#B9C8BF] text-xs mt-1">{{ $s['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section id="keunggulan" class="py-20 bg-[#F6F5F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div>
                    <p class="text-[#B8861E] text-xs uppercase tracking-[0.18em] mb-2" style="font-weight: 700;">Kenapa Lebah Badminton</p>
                    <h2 class="text-[#0B2B1A] tracking-tight" style="font-weight: 800; font-size: 2rem;">Dirancang untuk Jadwal Main yang Pasti</h2>
                </div>
                <p class="text-[#526158] text-sm max-w-md">
                    Sistem pemesanan langsung yang transparan untuk seluruh pemain dan komunitas badminton di Ciledug, Tangerang dan sekitarnya.
                </p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 bg-white border border-[#DCE1DB] divide-y md:divide-y-0 md:divide-x divide-[#DCE1DB]">
                @foreach([
                    ['num' => '01', 'icon' => 'clock', 'title' => 'Jadwal Real-Time', 'desc' => 'Lihat slot kosong dan terisi dari jam 07.00–22.00 WIB secara langsung tanpa perlu tanya manual.'],
                    ['num' => '02', 'icon' => 'check-circle', 'title' => 'DP 50% atau Lunas', 'desc' => 'Selesai dalam 3 tahap: pilih lapangan dan jam, pilih skema DP 50% atau Lunas 100%, lalu unggah bukti bayar.'],
                    ['num' => '03', 'icon' => 'shield', 'title' => 'Verifikasi Terjamin', 'desc' => 'Setiap bukti transfer diperiksa langsung oleh staf operasional sehingga jadwal Anda aman tercatat.'],
                ] as $f)
                    <div class="p-8">
                        <div class="flex items-center justify-between mb-6 pb-4 border-b border-[#ECEEEB]">
                            <span class="text-[#B8861E] text-sm tabular-nums" style="font-weight: 800;">{{ $f['num'] }}</span>
                            <x-icon :name="$f['icon']" class="w-5 h-5 text-[#113D25]" />
                        </div>
                        <h3 class="text-[#101D16] mb-2.5" style="font-weight: 700; font-size: 1.1rem;">{{ $f['title'] }}</h3>
                        <p class="text-[#526158] text-sm leading-relaxed">{{ $f['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Courts --}}
    <section id="lapangan" class="py-20 bg-white border-y border-[#DCE1DB]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div>
                    <p class="text-[#B8861E] text-xs uppercase tracking-[0.18em] mb-2" style="font-weight: 700;">Fasilitas Arena</p>
                    <h2 class="text-[#0B2B1A] tracking-tight" style="font-weight: 800; font-size: 2rem;">Pilihan Lapangan Kami</h2>
                </div>
                <div class="inline-flex items-center gap-3 px-4 py-2 bg-[#F6F5F0] border border-[#DCE1DB] rounded-[3px] text-sm">
                    <span class="text-[#526158]">{{ count($courts) }} Lapangan Reguler</span>
                    <span class="text-[#DCE1DB]">|</span>
                    <span class="text-[#0B2B1A] tabular-nums" style="font-weight: 700;">Tarif seragam {{ \App\Services\DummyDataService::formatCurrency($defaultPrice) }}/jam</span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($courts as $idx => $court)
                    <div class="bg-[#FAFAF8] border border-[#DCE1DB] rounded-[3px] overflow-hidden hover:border-[#113D25] transition-colors flex flex-col">
                        <div class="relative aspect-[16/10] bg-[#0B2B1A]">
                            <img src="{{ asset(ltrim($court['image'], '/')) }}" alt="{{ $court['name'] }}" class="w-full h-full object-cover" />
                            <div class="absolute top-3 left-3">
                                <span class="px-2.5 py-1 bg-[#0B2B1A]/90 border border-[#D9A736]/50 text-[#E8BC52] rounded-[2px] text-[11px] uppercase tracking-wider tabular-nums" style="font-weight: 700;">
                                    0{{ $idx + 1 }}
                                </span>
                            </div>
                            @if(!$court['isActive'])
                                <div class="absolute inset-0 bg-[#071D11]/75 flex items-center justify-center">
                                    <span class="text-white text-xs uppercase tracking-wider border border-white/30 px-3 py-1" style="font-weight: 700;">Tidak Tersedia</span>
                                </div>
                            @endif
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="text-[#101D16] mb-1.5" style="font-weight: 700; font-size: 1.1rem;">{{ $court['name'] }}</h3>
                                <p class="text-[#526158] text-sm leading-relaxed mb-4">{{ $court['description'] }}</p>
                            </div>
                            <div class="flex items-center justify-between pt-4 border-t border-[#E5E9E3]">
                                <span class="text-[#0B2B1A] tabular-nums" style="font-weight: 800;">
                                    {{ \App\Services\DummyDataService::formatCurrency($court['pricePerHour']) }}<span class="text-[#526158] text-xs font-normal">/jam</span>
                                </span>
                                @if($court['isActive'])
                                    <span class="inline-flex items-center gap-1.5 text-[#114A2B] text-xs uppercase tracking-wide" style="font-weight: 700;">
                                        <span class="w-2 h-2 bg-[#16803C] rounded-[1px]"></span>Tersedia
                                    </span>
                                @else
                                    <span class="text-[#526158] text-xs uppercase tracking-wide">Tutup</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-10 flex flex-wrap gap-3 justify-start">
                <a href="{{ route('customer.booking') }}" class="inline-flex items-center gap-2.5 bg-[#0B2B1A] text-[#F6EBD0] px-7 py-3.5 rounded-[3px] hover:bg-[#14452B] transition-colors text-sm uppercase tracking-wide" style="font-weight: 700;">
                    Cek Jadwal &amp; Mulai Booking <x-icon name="arrow-right" class="w-4 h-4 text-[#E8BC52]" />
                </a>
                <a href="{{ route('login') }}" class="inline-flex items-center gap-2 bg-[#F6F5F0] border border-[#CFD6CE] text-[#101D16] px-6 py-3.5 rounded-[3px] hover:border-[#113D25] transition-colors text-sm uppercase tracking-wide" style="font-weight: 700;">
                    Masuk Akun Demo
                </a>
            </div>
        </div>
    </section>

    {{-- Steps --}}
    <section id="cara-booking" class="py-20 bg-[#0B2B1A] text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-12">
                <p class="text-[#E8BC52] text-xs uppercase tracking-[0.18em] mb-2" style="font-weight: 700;">Alur Pemesanan</p>
                <h2 class="text-[#F6EBD0] tracking-tight" style="font-weight: 800; font-size: 2rem;">Cara Booking di Hall GOR Badminton Lebah</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach([
                    ['step' => '01', 'title' => 'Pilih Jadwal', 'desc' => 'Pilih Lapangan A, B, atau C beserta tanggal dan jam bermain yang masih kosong.'],
                    ['step' => '02', 'title' => 'Bayar DP 50% / Lunas', 'desc' => 'Pilih skema DP (50%) atau Lunas (100%) lalu transfer ke rekening resmi BCA Cabang Ciledug.'],
                    ['step' => '03', 'title' => 'Upload & Konfirmasi', 'desc' => 'Unggah bukti transfer (JPG/PNG/PDF maks. 2MB) lalu tunggu verifikasi cepat dari admin.'],
                ] as $s)
                    <div class="p-7 bg-[#0F3621] border border-[#D9A736]/25 rounded-[3px]">
                        <div class="inline-flex items-center px-2.5 py-1 border border-[#D9A736]/50 text-[#E8BC52] text-xs uppercase tracking-widest mb-5 tabular-nums" style="font-weight: 800;">
                            Langkah {{ $s['step'] }}
                        </div>
                        <h3 class="text-white mb-2.5" style="font-weight: 700; font-size: 1.1rem;">{{ $s['title'] }}</h3>
                        <p class="text-[#B9C8BF] text-sm leading-relaxed">{{ $s['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Footer --}}
    <footer id="kontak" class="bg-[#071D11] text-[#9FB2A7] py-12 border-t border-[#D9A736]/25">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-8">
                <div>
                    <div class="mb-4">
                        <x-brand-logo variant="dark" size="sm" />
                    </div>
                    <p class="text-sm leading-relaxed max-w-xs">
                        Sistem reservasi lapangan badminton resmi Hall GOR Badminton Lebah di Ciledug, Kota Tangerang.
                    </p>
                </div>
                <div>
                    <h4 class="text-[#F6EBD0] mb-4 text-xs uppercase tracking-widest" style="font-weight: 700;">Jam Operasional</h4>
                    <p class="text-sm">Setiap Hari: {{ $gor['hours'] }}</p>
                    <p class="text-sm mt-1">Termasuk hari libur nasional</p>
                </div>
                <div>
                    <h4 class="text-[#F6EBD0] mb-4 text-xs uppercase tracking-widest" style="font-weight: 700;">Kontak &amp; Lokasi</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-start gap-2">
                            <x-icon name="map-pin" class="w-4 h-4 text-[#D9A736] flex-shrink-0 mt-0.5" />
                            <span>{{ $gor['address'] }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-icon name="phone" class="w-4 h-4 text-[#D9A736] flex-shrink-0" />
                            <span>{{ $gor['phone'] }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-icon name="mail" class="w-4 h-4 text-[#D9A736] flex-shrink-0" />
                            <span>{{ $gor['email'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="border-t border-white/10 pt-6 text-xs text-[#7D9186] flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>© 2026 Hall GOR Badminton Lebah — Ciledug, Kota Tangerang. All rights reserved.</span>
                <span>Reservasi Online Lapangan Badminton</span>
            </div>
        </div>
    </footer>
</div>
@endsection
