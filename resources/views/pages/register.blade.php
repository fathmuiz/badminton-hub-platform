@extends('layouts.app')

@section('title', 'Daftar Akun — Hall GOR Badminton Lebah')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-[#F6F5F0] p-4"
     x-data="{
         form: {
             name: @js(old('name', '')),
             email: @js(old('email', '')),
             phone: @js(old('phone', '')),
             password: '',
             confirmPassword: ''
         },
         agreed: false,
         showPw: false,
         errors: {},
         loading: false,
         policyModal: null,
         validateAndSubmit(e) {
             const errs = {};
             if (!this.form.name.trim()) errs.name = 'Nama lengkap wajib diisi';
             if (!this.form.email.trim()) errs.email = 'Email wajib diisi';
             else if (!/^[a-zA-Z0-9._%+-]+@gmail\.com$/i.test(this.form.email)) errs.email = 'Pendaftaran akun wajib menggunakan alamat email @gmail.com';
             if (this.form.phone.replace(/\D/g, '').length < 10) errs.phone = 'Nomor telepon minimal 10 digit';
             if (this.form.password.length < 8) errs.password = 'Password minimal 8 karakter';
             if (this.form.password !== this.form.confirmPassword) errs.confirmPassword = 'Konfirmasi password tidak cocok';
             if (!this.agreed) errs.terms = 'Anda harus menyetujui syarat & ketentuan';
             this.errors = errs;
             if (Object.keys(errs).length > 0) {
                 e.preventDefault();
                 return;
             }
             this.loading = true;
         }
     }"
     @pageshow.window="if ($event.persisted) loading = false">
    <div class="w-full max-w-md">
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-8">
            <a href="{{ route('landing') }}" class="inline-flex items-center mb-6">
                <x-brand-logo variant="light" size="sm" />
            </a>
            <h1 class="text-[#101D16] mb-1 tracking-tight" style="font-weight: 800; font-size: 1.5rem;">Buat Akun Baru</h1>
            <p class="text-[#526158] mb-6 text-sm">Daftar untuk memesan lapangan di Hall GOR Badminton Lebah.</p>

            @if($errors->any())
                <div class="bg-[#FDECEC] border border-[#F2BCBC] rounded-[3px] p-3 mb-4 text-[#A82828] text-xs space-y-1">
                    @foreach($errors->all() as $err)
                        <p>{{ $err }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register.post') }}" @submit="validateAndSubmit($event)" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Nama Lengkap</label>
                    <input type="text" name="name" x-model="form.name" @input="delete errors.name" placeholder="Masukkan nama lengkap"
                           :class="errors.name ? 'border-[#C53030] bg-[#FDECEC]' : 'border-[#CFD6CE] bg-[#FAFAF8]'"
                           class="w-full px-3.5 py-2.5 border rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
                    <p x-show="errors.name" x-text="errors.name" class="text-[#A82828] text-xs mt-1"></p>
                </div>

                <div>
                    <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Email</label>
                    <input type="email" name="email" x-model="form.email" @input="delete errors.email" placeholder="nama@gmail.com"
                           pattern="[A-Za-z0-9._%+-]+@[Gg][Mm][Aa][Ii][Ll]\.com" title="Pendaftaran akun wajib menggunakan alamat email @gmail.com." required
                           :class="errors.email ? 'border-[#C53030] bg-[#FDECEC]' : 'border-[#CFD6CE] bg-[#FAFAF8]'"
                           class="w-full px-3.5 py-2.5 border rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
                    <p class="text-xs text-[#526158] mt-1">Gunakan alamat email @gmail.com untuk mendaftar.</p>
                    <p x-show="errors.email" x-text="errors.email" class="text-[#A82828] text-xs mt-1"></p>
                </div>

                <div>
                    <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Nomor Telepon / WhatsApp</label>
                    <input type="tel" name="phone" x-model="form.phone" @input="delete errors.phone" placeholder="0812-3456-7890"
                           :class="errors.phone ? 'border-[#C53030] bg-[#FDECEC]' : 'border-[#CFD6CE] bg-[#FAFAF8]'"
                           class="w-full px-3.5 py-2.5 border rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
                    <p x-show="errors.phone" x-text="errors.phone" class="text-[#A82828] text-xs mt-1"></p>
                </div>

                <div>
                    <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Password</label>
                    <div class="relative">
                        <input :type="showPw ? 'text' : 'password'" name="password" x-model="form.password" @input="delete errors.password" placeholder="Min. 8 karakter"
                               :class="errors.password ? 'border-[#C53030] bg-[#FDECEC]' : 'border-[#CFD6CE] bg-[#FAFAF8]'"
                               class="w-full px-3.5 py-2.5 border rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors pr-11 text-sm" />
                        <button type="button" @click="showPw = !showPw" class="absolute right-3 top-2.5 text-[#526158]">
                            <template x-if="!showPw"><x-icon name="eye" class="w-5 h-5" /></template>
                            <template x-if="showPw"><x-icon name="eye-off" class="w-5 h-5" /></template>
                        </button>
                    </div>
                    <p x-show="errors.password" x-text="errors.password" class="text-[#A82828] text-xs mt-1"></p>
                </div>

                <div>
                    <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" x-model="form.confirmPassword" @input="delete errors.confirmPassword" placeholder="Ulangi password"
                           :class="errors.confirmPassword ? 'border-[#C53030] bg-[#FDECEC]' : 'border-[#CFD6CE] bg-[#FAFAF8]'"
                           class="w-full px-3.5 py-2.5 border rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
                    <p x-show="errors.confirmPassword" x-text="errors.confirmPassword" class="text-[#A82828] text-xs mt-1"></p>
                </div>

                <div>
                    <div class="flex items-start gap-3">
                        <input id="agree-terms" type="checkbox" x-model="agreed" @change="delete errors.terms"
                               class="mt-1 rounded-[2px] accent-[#113D25] cursor-pointer" />
                        <span class="text-sm text-[#526158]">
                            <label for="agree-terms" class="cursor-pointer">Saya menyetujui </label>
                            <button type="button" @click="policyModal = 'terms'" class="text-[#113D25] hover:underline" style="font-weight: 600;">Syarat &amp; Ketentuan</button>
                            serta
                            <button type="button" @click="policyModal = 'privacy'" class="text-[#113D25] hover:underline" style="font-weight: 600;">Kebijakan Privasi</button>
                            Hall GOR Badminton Lebah.
                        </span>
                    </div>
                    <p x-show="errors.terms" x-text="errors.terms" class="text-[#A82828] text-xs mt-1"></p>
                </div>

                <button type="submit" :disabled="loading"
                        class="w-full bg-[#0B2B1A] text-[#F6EBD0] py-3 rounded-[3px] hover:bg-[#14452B] transition-colors disabled:opacity-60 text-sm uppercase tracking-wide"
                        style="font-weight: 700;">
                    <span x-text="loading ? 'Mendaftar...' : 'Buat Akun'"></span>
                </button>
            </form>

            <p class="text-center text-[#526158] mt-5 text-sm">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="text-[#113D25] hover:underline" style="font-weight: 700;">Masuk</a>
            </p>
        </div>
    </div>

    {{-- Modal Syarat & Ketentuan / Kebijakan Privasi --}}
    <div x-show="policyModal !== null" x-cloak class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 max-w-md w-full" @click.outside="policyModal = null">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#ECEEEB]">
                <h2 class="text-[#101D16]" style="font-weight: 800;" x-text="policyModal === 'terms' ? 'Syarat & Ketentuan' : 'Kebijakan Privasi'"></h2>
                <button type="button" @click="policyModal = null" class="p-1.5 hover:bg-[#F6F5F0] rounded-[2px]">
                    <x-icon name="x" class="w-5 h-5 text-[#526158]" />
                </button>
            </div>
            <div class="text-sm text-[#526158] space-y-2.5 leading-relaxed">
                <template x-if="policyModal === 'terms'">
                    <div class="space-y-2.5">
                        <p>1. Pemesanan lapangan dilakukan sesuai jam operasional 07.00 – 22.00 WIB.</p>
                        <p>2. Pembayaran wajib lunas 100% melalui QRIS atau Tunai Kasir. Bukti foto tidak diperlukan; pembayaran dikonfirmasi admin/kasir.</p>
                        <p>3. Pembatalan dapat dilakukan selama status masih menunggu pembayaran.</p>
                    </div>
                </template>
                <template x-if="policyModal === 'privacy'">
                    <div class="space-y-2.5">
                        <p>1. Data nama, email, dan nomor telepon digunakan untuk identifikasi reservasi lapangan di Hall GOR Badminton Lebah Ciledug.</p>
                        <p>2. Data transaksi pembayaran digunakan untuk pencatatan dan konfirmasi pembayaran oleh admin/kasir.</p>
                    </div>
                </template>
            </div>
            <button type="button" @click="policyModal = null"
                    class="mt-5 w-full py-2.5 bg-[#0B2B1A] text-[#F6EBD0] rounded-[3px] text-xs uppercase tracking-wider hover:bg-[#14452B]"
                    style="font-weight: 700;">
                Tutup
            </button>
        </div>
    </div>
</div>
@endsection
