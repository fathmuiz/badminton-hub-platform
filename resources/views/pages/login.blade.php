@extends('layouts.app')

@section('title', 'Masuk — Hall GOR Badminton Lebah')

@section('content')
<div class="min-h-screen flex bg-[#F6F5F0]"
     x-data="{
         email: @js(old('email', '')),
         password: '',
         showPassword: false,
         loading: false
     }"
     @pageshow.window="if ($event.persisted) loading = false">
    {{-- Form side --}}
    <div class="flex-1 flex items-center justify-center p-6 sm:p-10 bg-white">
        <div class="w-full max-w-md">
            <a href="{{ route('landing') }}" class="inline-flex items-center mb-8">
                <x-brand-logo variant="light" subtitle="Ciledug • Tangerang" />
            </a>

            <h1 class="text-[#101D16] mb-1.5 tracking-tight" style="font-weight: 800; font-size: 1.75rem;">Masuk ke Akun</h1>
            <p class="text-[#526158] text-sm mb-6">Kelola jadwal bermain dan reservasi lapangan Anda.</p>


            @if(session('register_success'))
                <div class="bg-[#E7F3EC] border border-[#B4D8C1] rounded-[3px] p-3 mb-4 text-[#114A2B] text-sm">
                    {{ session('register_success') }}
                </div>
            @endif

            @if(session('status'))
                <div class="bg-[#E7F3EC] border border-[#B4D8C1] rounded-[3px] p-3 mb-4 text-[#114A2B] text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if(session('login_error'))
                <div class="bg-[#FDECEC] border border-[#F2BCBC] rounded-[3px] p-3 mb-4 text-[#A82828] text-sm">
                    {{ session('login_error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="bg-[#FDECEC] border border-[#F2BCBC] rounded-[3px] p-3 mb-4 text-[#A82828] text-sm space-y-1">
                    @foreach($errors->all() as $err)
                        <p>{{ $err }}</p>
                    @endforeach
                </div>
            @endif


            <form method="POST" action="{{ route('login.post') }}" @submit="loading = true" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Email</label>
                    <input type="email" name="email" x-model="email" placeholder="nama@gmail.com"
                           pattern="[A-Za-z0-9._%+-]+@[Gg][Mm][Aa][Ii][Ll]\.com" title="Login wajib menggunakan alamat email @gmail.com." required
                           class="w-full px-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
                </div>
                <div>
                    <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Password</label>
                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'" name="password" x-model="password" placeholder="••••••••" required
                               class="w-full px-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors pr-11 text-sm" />
                        <button type="button" @click="showPassword = !showPassword" class="absolute right-3 top-2.5 text-[#526158] hover:text-[#101D16]">
                            <template x-if="!showPassword"><x-icon name="eye" class="w-5 h-5" /></template>
                            <template x-if="showPassword"><x-icon name="eye-off" class="w-5 h-5" /></template>
                        </button>
                    </div>
                </div>
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm text-[#526158] cursor-pointer">
                        <input type="checkbox" name="remember" value="1" class="rounded-[2px] accent-[#113D25]" />Ingat saya
                    </label>
                    <a href="{{ route('forgot-password') }}" class="text-[#113D25] text-sm hover:underline" style="font-weight: 600;">
                        Lupa Password?
                    </a>
                </div>
                <button type="submit" :disabled="loading"
                        class="w-full bg-[#0B2B1A] text-[#F6EBD0] py-3 rounded-[3px] hover:bg-[#14452B] transition-colors disabled:opacity-60 text-sm uppercase tracking-wide"
                        style="font-weight: 700;">
                    <span x-text="loading ? 'Memproses...' : 'Masuk'"></span>
                </button>
            </form>

            <p class="text-center text-[#526158] mt-6 text-sm">
                Belum punya akun?
                <a href="{{ route('register') }}" class="text-[#113D25] hover:underline" style="font-weight: 700;">Daftar Sekarang</a>
            </p>
        </div>
    </div>

    {{-- Image side --}}
    <div class="hidden lg:flex flex-1 relative overflow-hidden bg-[#071D11]">
        <img
            src="{{ asset('images/WhatsApp_Image_2026-12-03_at_16.44.40.jpeg') }}"
            alt="Arena Hall GOR Badminton Lebah"
            class="absolute inset-0 w-full h-full object-cover"
        />
        <div class="absolute inset-0 bg-gradient-to-t from-[#06180E]/92 via-[#0B2B1A]/55 to-[#0B2B1A]/20"></div>
        <div class="absolute bottom-12 left-10 right-10 text-white">
            <p class="text-[#E8BC52] text-xs uppercase tracking-[0.2em] mb-2" style="font-weight: 700;">Hall GOR Badminton Lebah • Ciledug</p>
            <h2 style="font-weight: 800; font-size: 1.75rem;" class="leading-tight">Booking dalam 3 Langkah Jelas</h2>
            <div class="mt-5 space-y-3">
                @foreach([
                    'Pilih lapangan & jam yang tersedia',
                    'Bayar Lunas 100% via QRIS atau Tunai Kasir',
                    'Pembayaran dikonfirmasi admin/kasir',
                ] as $i => $step)
                    <div class="flex items-center gap-3">
                        <div class="w-7 h-7 rounded-[2px] bg-[#D9A736] flex items-center justify-center text-[#0B2B1A] text-xs flex-shrink-0 tabular-nums" style="font-weight: 800;">0{{ $i + 1 }}</div>
                        <span class="text-[#DCE5DF] text-sm">{{ $step }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
