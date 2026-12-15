@extends('layouts.app')

@section('title', 'Reset Password — Hall GOR Badminton Lebah')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-[#F6F5F0] p-4">
    <div class="w-full max-w-md bg-white border border-[#DCE1DB] rounded-[3px] p-8"
         x-data="{
             secondsRemaining: {{ (int) $remainingSeconds }},
             sendingOtp: false,
             countdown() {
                 if (this.secondsRemaining > 0) {
                     window.setTimeout(() => {
                         this.secondsRemaining = Math.max(0, this.secondsRemaining - 1);
                         this.countdown();
                     }, 1000);
                 }
             }
         }"
         x-init="countdown()">
        <a href="{{ route('landing') }}" class="inline-flex items-center mb-6">
            <x-brand-logo variant="light" size="sm" />
        </a>

        <h1 class="text-[#101D16] mb-1 tracking-tight" style="font-weight: 800; font-size: 1.5rem;">Verifikasi Kode OTP</h1>
        <p class="text-[#526158] mb-6 text-sm">Masukkan kode 6 digit yang dikirim ke email Anda, lalu buat password baru.</p>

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

        <form method="POST" action="{{ route('reset-password.update') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Email @gmail.com</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" placeholder="nama@gmail.com"
                       pattern="[A-Za-z0-9._%+-]+@[Gg][Mm][Aa][Ii][Ll]\.com" title="Gunakan alamat email @gmail.com." autocomplete="email" required
                       class="w-full px-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
            </div>
            <div>
                <label for="otp" class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Kode OTP 6 Digit</label>
                <input id="otp" type="text" name="otp" value="{{ old('otp') }}" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="123456" required
                       class="w-full px-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm tracking-[0.3em]" />
            </div>
            <div>
                <label for="password" class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Password Baru</label>
                <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" required
                       class="w-full px-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
            </div>
            <div>
                <label for="password_confirmation" class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Konfirmasi Password Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" placeholder="Ulangi password baru" required
                       class="w-full px-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
            </div>
            <button type="submit" class="w-full bg-[#0B2B1A] text-[#F6EBD0] py-3 rounded-[3px] hover:bg-[#14452B] transition-colors text-sm uppercase tracking-wide" style="font-weight: 700;">
                Simpan Password Baru
            </button>
        </form>

        <form method="POST" action="{{ route('forgot-password.send') }}" class="mt-3" x-on:submit="sendingOtp = true">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}" />
            <button type="submit" :disabled="secondsRemaining > 0 || sendingOtp" :aria-busy="sendingOtp"
                    class="w-full border border-[#113D25] text-[#113D25] py-2.5 rounded-[3px] hover:bg-[#F6F8F5] transition-colors disabled:opacity-50 disabled:cursor-not-allowed text-sm" style="font-weight: 700;">
                <span x-text="sendingOtp ? 'Mengirim OTP...' : 'Kirim Ulang OTP' + (secondsRemaining > 0 ? ' (' + secondsRemaining + ' detik)' : '')">Kirim Ulang OTP</span>
            </button>
        </form>

        <p class="text-center text-[#526158] mt-5 text-xs">Kode OTP berlaku selama 5 menit. Periksa folder spam jika email belum terlihat.</p>
        <p class="text-center text-[#526158] mt-3 text-sm">
            <a href="{{ route('forgot-password') }}" class="text-[#113D25] hover:underline" style="font-weight: 700;">Ganti alamat email</a>
        </p>
    </div>
</div>
@endsection
