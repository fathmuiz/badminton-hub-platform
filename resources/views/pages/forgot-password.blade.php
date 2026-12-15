@extends('layouts.app')

@section('title', 'Lupa Password — Hall GOR Badminton Lebah')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-[#F6F5F0] p-4">
    <div class="w-full max-w-md bg-white border border-[#DCE1DB] rounded-[3px] p-8">
        <a href="{{ route('landing') }}" class="inline-flex items-center mb-6">
            <x-brand-logo variant="light" size="sm" />
        </a>

        <h1 class="text-[#101D16] mb-1 tracking-tight" style="font-weight: 800; font-size: 1.5rem;">Lupa Password?</h1>
        <p class="text-[#526158] mb-6 text-sm">Masukkan email Gmail yang terdaftar. Kami akan mengirim kode OTP untuk mengatur ulang password Anda.</p>

        @if(session('status'))
            <div class="bg-[#E7F3EC] border border-[#B4D8C1] rounded-[3px] p-3 mb-4 text-[#114A2B] text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-[#FDECEC] border border-[#F2BCBC] rounded-[3px] p-3 mb-4 text-[#A82828] text-sm space-y-1">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('forgot-password.send') }}" class="space-y-4" x-data="{ sending: false }" x-on:submit="sending = true">
            @csrf
            <div>
                <label for="email" class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Email @gmail.com</label>
                <input id="email" type="email" name="email" value="{{ old('email', session('password_reset_email', '')) }}" placeholder="nama@gmail.com"
                       pattern="[A-Za-z0-9._%+-]+@[Gg][Mm][Aa][Ii][Ll]\.com" title="Gunakan alamat email @gmail.com." autocomplete="email" required
                       class="w-full px-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
            </div>
            <button type="submit" :disabled="sending" :aria-busy="sending" class="w-full bg-[#0B2B1A] text-[#F6EBD0] py-3 rounded-[3px] hover:bg-[#14452B] transition-colors disabled:opacity-60 disabled:cursor-not-allowed text-sm uppercase tracking-wide" style="font-weight: 700;">
                <span x-text="sending ? 'Mengirim OTP...' : 'Kirim Kode OTP'">Kirim Kode OTP</span>
            </button>
        </form>

        <p class="text-center text-[#526158] mt-5 text-sm">
            Ingat password Anda?
            <a href="{{ route('login') }}" class="text-[#113D25] hover:underline" style="font-weight: 700;">Kembali ke Login</a>
        </p>
    </div>
</div>
@endsection
