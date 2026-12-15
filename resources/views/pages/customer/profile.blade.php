@extends('layouts.customer')

@section('title', 'Profil Saya — Hall GOR Badminton Lebah')

@section('content')
@php
    $userName = $currentUser['name'] ?? 'Andi Pratama';
    $userPhone = $currentUser['phone'] ?? '08111222333';
    $userEmail = $currentUser['email'] ?? 'andi.pratama@gmail.com';
    $initial = strtoupper(substr($userName, 0, 1));
@endphp

<div class="max-w-lg mx-auto"
     x-data="{
         name: @js($userName),
         phone: @js($userPhone),
         savingProfile: false,
         saved: false,
         profileError: '',
         pw: { current: '', next: '', confirm: '' },
         savingPw: false,
         pwMsg: null,
         async saveProfile() {
             if (!this.name.trim()) return;
             this.savingProfile = true;
             this.profileError = '';
             try {
                 const res = await fetch('{{ route('profile.update') }}', {
                     method: 'PUT',
                     headers: {
                         'Content-Type': 'application/json',
                         'Accept': 'application/json',
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                     },
                     body: JSON.stringify({ name: this.name, phone: this.phone })
                 });
                 const data = await res.json();
                 if (!res.ok) {
                     this.profileError = Object.values(data.errors || {})[0]?.[0] || data.message || 'Gagal menyimpan profil.';
                 } else {
                     this.name = data.user.name;
                     this.phone = data.user.phone;
                     this.saved = true;
                     setTimeout(() => this.saved = false, 2500);
                 }
             } catch (e) {
                 this.profileError = 'Terjadi kesalahan koneksi.';
             } finally {
                 this.savingProfile = false;
             }
         },
         async changePassword() {
             this.pwMsg = null;
             if (this.pw.next.length < 8) {
                 this.pwMsg = { type: 'error', text: 'Password baru minimal 8 karakter.' };
                 return;
             }
             if (this.pw.next !== this.pw.confirm) {
                 this.pwMsg = { type: 'error', text: 'Konfirmasi password baru tidak cocok.' };
                 return;
             }
             this.savingPw = true;
             try {
                 const res = await fetch('{{ route('profile.password') }}', {
                     method: 'PUT',
                     headers: {
                         'Content-Type': 'application/json',
                         'Accept': 'application/json',
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                     },
                     body: JSON.stringify({
                         current_password: this.pw.current,
                         password: this.pw.next,
                         password_confirmation: this.pw.confirm
                     })
                 });
                 const data = await res.json();
                 if (!res.ok) {
                     const msg = Object.values(data.errors || {})[0]?.[0] || data.message || 'Gagal memperbarui password.';
                     this.pwMsg = { type: 'error', text: msg };
                 } else {
                     this.pwMsg = { type: 'success', text: data.message || 'Password berhasil diperbarui.' };
                     this.pw = { current: '', next: '', confirm: '' };
                 }
             } catch (e) {
                 this.pwMsg = { type: 'error', text: 'Terjadi kesalahan koneksi.' };
             } finally {
                 this.savingPw = false;
             }
         }
     }">
    <h1 class="text-[#101D16] mb-6 tracking-tight" style="font-weight: 800; font-size: 1.75rem;">Profil Saya</h1>

    <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5 text-center">
        <div class="relative inline-block mb-4">
            <div class="w-20 h-20 bg-[#0B2B1A] rounded-[3px] flex items-center justify-center text-[#E8BC52] mx-auto" style="font-size: 1.75rem; font-weight: 800;">
                {{ $initial }}
            </div>
        </div>
        <h2 style="font-weight: 700;" class="text-[#101D16]" x-text="name">{{ $userName }}</h2>
        <p class="text-[#526158] text-sm">{{ $userEmail }}</p>
        <span class="inline-block mt-2.5 px-2.5 py-0.5 bg-[#E7F3EC] border border-[#B4D8C1] text-[#114A2B] rounded-[2px] text-[11px] uppercase tracking-wider" style="font-weight: 700;">
            Pelanggan
        </span>
    </div>

    <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5">
        <h2 class="text-[#101D16] mb-5 text-xs uppercase tracking-wider" style="font-weight: 800;">Edit Informasi</h2>
        <form @submit.prevent="saveProfile()" class="space-y-4">
            <div>
                <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Nama Lengkap</label>
                <div class="relative">
                    <x-icon name="user" class="absolute left-3 top-2.5 w-4 h-4 text-[#526158]" />
                    <input type="text" x-model="name" required
                           class="w-full pl-9 pr-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
                </div>
            </div>
            <div>
                <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">No. Telepon / WhatsApp</label>
                <div class="relative">
                    <x-icon name="phone" class="absolute left-3 top-2.5 w-4 h-4 text-[#526158]" />
                    <input type="tel" x-model="phone" required
                           class="w-full pl-9 pr-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
                </div>
            </div>
            <div>
                <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Email</label>
                <div class="relative">
                    <x-icon name="mail" class="absolute left-3 top-2.5 w-4 h-4 text-[#8A988F]" />
                    <input type="email" value="{{ $userEmail }}" disabled
                           class="w-full pl-9 pr-3.5 py-2.5 bg-[#ECEEEB] border border-[#DCE1DB] rounded-[3px] text-[#526158] cursor-not-allowed text-sm" />
                </div>
                <p class="text-xs text-[#526158] mt-1">Email tidak dapat diubah</p>
            </div>
            <p x-show="profileError" x-cloak x-text="profileError" class="text-xs text-[#A82828]"></p>
            <button type="submit" :disabled="savingProfile"
                    :class="saved ? 'bg-[#166534] text-white' : 'bg-[#0B2B1A] text-[#F6EBD0] hover:bg-[#14452B]'"
                    class="w-full py-3 rounded-[3px] transition-colors flex items-center justify-center gap-2 text-xs uppercase tracking-wider disabled:opacity-60"
                    style="font-weight: 700;">
                <template x-if="saved">
                    <span class="inline-flex items-center gap-2"><x-icon name="check-circle" class="w-4 h-4" />Tersimpan</span>
                </template>
                <template x-if="!saved">
                    <span>Simpan Perubahan</span>
                </template>
            </button>
        </form>
    </div>

    <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5">
        <h2 class="text-[#101D16] mb-4 text-xs uppercase tracking-wider" style="font-weight: 800;">Ubah Password</h2>
        <form @submit.prevent="changePassword()" class="space-y-3">
            <div>
                <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Password Saat Ini</label>
                <div class="relative">
                    <x-icon name="lock" class="absolute left-3 top-2.5 w-4 h-4 text-[#526158]" />
                    <input type="password" placeholder="••••••••" x-model="pw.current" required
                           class="w-full pl-9 pr-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
                </div>
            </div>
            <div>
                <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Password Baru</label>
                <div class="relative">
                    <x-icon name="lock" class="absolute left-3 top-2.5 w-4 h-4 text-[#526158]" />
                    <input type="password" placeholder="••••••••" x-model="pw.next" required
                           class="w-full pl-9 pr-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
                </div>
            </div>
            <div>
                <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Konfirmasi Password Baru</label>
                <div class="relative">
                    <x-icon name="lock" class="absolute left-3 top-2.5 w-4 h-4 text-[#526158]" />
                    <input type="password" placeholder="••••••••" x-model="pw.confirm" required
                           class="w-full pl-9 pr-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white transition-colors text-sm" />
                </div>
            </div>
            <div x-show="pwMsg" x-cloak
                 :class="pwMsg?.type === 'success' ? 'bg-[#E7F3EC] border-[#B4D8C1] text-[#114A2B]' : 'bg-[#FDECEC] border-[#F2BCBC] text-[#A82828]'"
                 class="p-3 rounded-[3px] text-xs border" x-text="pwMsg?.text"></div>
            <button type="submit" class="w-full py-2.5 border border-[#0B2B1A] text-[#0B2B1A] rounded-[3px] hover:bg-[#0B2B1A] hover:text-[#F6EBD0] transition-colors text-xs uppercase tracking-wider" style="font-weight: 700;">
                Ubah Password
            </button>
        </form>
    </div>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit"
                class="w-full py-3 bg-[#FDECEC] border border-[#F2BCBC] text-[#A82828] rounded-[3px] hover:bg-[#FADADA] transition-colors flex items-center justify-center gap-2 text-xs uppercase tracking-wider"
                style="font-weight: 700;">
            <x-icon name="log-out" class="w-4 h-4" />Keluar dari Akun
        </button>
    </form>
</div>
@endsection
