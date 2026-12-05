@extends('layouts.admin')

@section('title', 'Data Booking & Verifikasi — Panel Admin Lebah Badminton')

@section('content')
<div x-data="adminBookingsManager(@js($bookings))">
    <div class="mb-6">
        <h1 style="font-weight: 800; font-size: 1.65rem;" class="text-[#101D16] tracking-tight">Data Booking</h1>
        <p class="text-[#526158] text-sm">Kelola, verifikasi bukti transfer, dan catat pelunasan booking DP pelanggan.</p>
    </div>

    {{-- Filters --}}
    <div class="flex flex-wrap gap-3 mb-5">
        <div class="relative flex-1 min-w-[200px]">
            <x-icon name="search" class="absolute left-3 top-2.5 w-4 h-4 text-[#526158]" />
            <input type="text" x-model="search" placeholder="Cari nama / kode LB-..."
                   class="w-full pl-9 pr-4 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-sm" />
        </div>
        <select x-model="filterStatus"
                class="px-3.5 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-[#101D16] text-sm">
            <option value="">Semua Status Booking</option>
            <option value="menunggu_pembayaran">Menunggu Pembayaran</option>
            <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
            <option value="dikonfirmasi">Dikonfirmasi</option>
            <option value="selesai">Selesai</option>
            <option value="dibatalkan">Dibatalkan</option>
        </select>
        <select x-model="filterPayment"
                class="px-3.5 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-[#101D16] text-sm">
            <option value="">Semua Status Pembayaran</option>
            <option value="belum_bayar">Belum Bayar</option>
            <option value="dp">DP (50%)</option>
            <option value="lunas">Lunas</option>
        </select>
        <select x-model="filterCourt"
                class="px-3.5 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-[#101D16] text-sm">
            <option value="">Semua Lapangan</option>
            <template x-for="c in uniqueCourts()" :key="c">
                <option :value="c" x-text="c"></option>
            </template>
        </select>
    </div>

    {{-- Table --}}
    <div class="bg-white border border-[#DCE1DB] rounded-[3px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#F6F5F0] border-b border-[#DCE1DB]">
                    <tr>
                        @foreach(['Kode', 'Pelanggan', 'Lapangan', 'Jadwal', 'Total / Dibayar', 'Pembayaran', 'Status', 'Aksi'] as $h)
                            <th class="px-4 py-3 text-left text-[#526158] text-[11px] uppercase tracking-wider" style="font-weight: 700;">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(b, i) in filteredBookings()" :key="b.id">
                        <tr :class="i % 2 === 0 ? 'bg-white' : 'bg-[#FAFAF8]'" class="hover:bg-[#F2F6F3] transition-colors border-b border-[#ECEEEB]">
                            <td class="px-4 py-3 text-xs text-[#526158] font-mono" x-text="b.code"></td>
                            <td class="px-4 py-3">
                                <p style="font-weight: 700;" class="text-sm text-[#101D16]" x-text="b.customerName"></p>
                                <p class="text-[#526158] text-xs" x-text="b.customerPhone"></p>
                            </td>
                            <td class="px-4 py-3 text-sm text-[#526158]" x-text="b.courtName"></td>
                            <td class="px-4 py-3">
                                <p class="text-sm text-[#101D16] tabular-nums" x-text="b.date"></p>
                                <p class="text-[#526158] text-xs tabular-nums" x-text="window.formatHour(b.startHour) + '–' + window.formatHour(b.endHour)"></p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-sm text-[#0B2B1A] tabular-nums" style="font-weight: 700;" x-text="window.formatRupiah(b.totalPrice)"></p>
                                <p class="text-[11px] text-[#526158] tabular-nums" x-text="'Masuk: ' + window.formatRupiah(b.paidAmount || 0)"></p>
                            </td>
                            <td class="px-4 py-3">
                                <span :class="paymentBadgeClass(b.paymentStatus)"
                                      class="inline-flex items-center px-2 py-0.5 rounded-[2px] text-[11px] tracking-wide uppercase border whitespace-nowrap"
                                      style="font-weight: 700;"
                                      x-text="paymentLabel(b.paymentStatus)"></span>
                            </td>
                            <td class="px-4 py-3">
                                <span :class="bookingBadgeClass(b.status)"
                                      class="inline-flex items-center px-2 py-0.5 rounded-[2px] text-[11px] tracking-wide uppercase border whitespace-nowrap"
                                      style="font-weight: 700;"
                                      x-text="bookingLabel(b.status)"></span>
                            </td>
                            <td class="px-4 py-3">
                                <button type="button" @click="openDetail(b)"
                                        class="flex items-center gap-1 text-[#113D25] text-xs hover:underline" style="font-weight: 700;">
                                    <x-icon name="eye" class="w-3.5 h-3.5" />Detail
                                </button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filteredBookings().length === 0" x-cloak>
                        <td colspan="8" class="px-4 py-10 text-center text-[#526158] text-sm">Tidak ada booking ditemukan</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Detail + Preview Bukti Transfer + Terima/Tolak + Catat Pelunasan --}}
    <div x-show="selectedBooking !== null" x-cloak class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] w-full max-w-lg max-h-[90vh] overflow-y-auto" @click.outside="selectedBooking = null">
            <div class="flex items-center justify-between p-5 border-b border-[#ECEEEB]">
                <h2 style="font-weight: 800;" class="text-[#101D16]">Detail Booking &amp; Verifikasi</h2>
                <button type="button" @click="selectedBooking = null" class="p-1.5 hover:bg-[#F6F5F0] rounded-[2px]">
                    <x-icon name="x" class="w-5 h-5 text-[#526158]" />
                </button>
            </div>

            <template x-if="selectedBooking">
                <div class="p-5 space-y-4">
                    <div class="bg-[#F6F5F0] border border-[#DCE1DB] rounded-[3px] p-4 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-[#526158]">Kode</span>
                            <span style="font-weight: 600;" class="text-[#101D16] font-mono" x-text="selectedBooking.code"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#526158]">Pelanggan</span>
                            <span style="font-weight: 600;" class="text-[#101D16]" x-text="selectedBooking.customerName"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#526158]">Telepon / Email</span>
                            <span style="font-weight: 600;" class="text-[#101D16] text-xs" x-text="selectedBooking.customerPhone + ' • ' + selectedBooking.customerEmail"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#526158]">Lapangan &amp; Jadwal</span>
                            <span style="font-weight: 600;" class="text-[#101D16] tabular-nums"
                                  x-text="selectedBooking.courtName + ' • ' + selectedBooking.date + ' (' + window.formatHour(selectedBooking.startHour) + '–' + window.formatHour(selectedBooking.endHour) + ')'"></span>
                        </div>
                        <hr class="border-[#DCE1DB]" />
                        <div class="flex justify-between">
                            <span class="text-[#526158]">Total Tagihan</span>
                            <span style="font-weight: 700;" class="text-[#101D16] tabular-nums" x-text="window.formatRupiah(selectedBooking.totalPrice)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#526158]">Sudah Dibayar</span>
                            <span style="font-weight: 700;" class="text-[#114A2B] tabular-nums" x-text="window.formatRupiah(selectedBooking.paidAmount || 0)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#526158]">Sisa Tagihan</span>
                            <span style="font-weight: 800;" :class="(selectedBooking.remainingAmount || 0) > 0 ? 'text-[#9A6E12]' : 'text-[#114A2B]'"
                                  class="tabular-nums" x-text="window.formatRupiah(selectedBooking.remainingAmount || 0)"></span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#101D16] text-sm" style="font-weight: 600;">Status Saat Ini</span>
                        <div class="flex items-center gap-1.5">
                            <span :class="paymentBadgeClass(selectedBooking.paymentStatus)"
                                  class="px-2 py-0.5 rounded-[2px] text-[11px] uppercase border" style="font-weight: 700;"
                                  x-text="paymentLabel(selectedBooking.paymentStatus)"></span>
                            <span :class="bookingBadgeClass(selectedBooking.status)"
                                  class="px-2 py-0.5 rounded-[2px] text-[11px] uppercase border" style="font-weight: 700;"
                                  x-text="bookingLabel(selectedBooking.status)"></span>
                        </div>
                    </div>

                    {{-- Preview Bukti Transfer --}}
                    <template x-if="selectedBooking.paymentProof">
                        <div class="border border-[#DCE1DB] rounded-[3px] p-3 bg-[#FAFAF8]">
                            <p class="text-xs uppercase tracking-wider text-[#101D16] mb-2" style="font-weight: 700;">Preview Bukti Transfer</p>
                            <img :src="selectedBooking.paymentProof" alt="Bukti Transfer" class="w-full max-h-52 object-contain rounded-[2px] border border-[#ECEEEB] bg-white mb-2" />
                            <p class="text-xs text-[#114A2B]" style="font-weight: 600;" x-text="selectedBooking.paymentProofLabel || 'Bukti pembayaran terunggah'"></p>
                        </div>
                    </template>

                    <template x-if="!selectedBooking.paymentProof">
                        <div class="bg-[#F6F5F0] border border-[#DCE1DB] rounded-[3px] p-3 text-xs text-[#526158]">
                            Belum ada gambar bukti transfer yang diunggah (atau pembayaran tunai di kasir).
                        </div>
                    </template>

                    <template x-if="selectedBooking.adminNotes">
                        <div class="bg-[#FEF6E0] border border-[#E8C872] rounded-[3px] p-3">
                            <p class="text-[#7A5912] text-sm"><span style="font-weight: 700;">Catatan Admin: </span><span x-text="selectedBooking.adminNotes"></span></p>
                        </div>
                    </template>

                    {{-- Tombol Catat Pelunasan (DP -> Lunas) --}}
                    <template x-if="selectedBooking.paymentStatus === 'dp' && selectedBooking.status !== 'dibatalkan'">
                        <div class="bg-[#FEF6E0] border border-[#E8C872] rounded-[3px] p-3.5 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs text-[#0B2B1A]" style="font-weight: 700;">Pelunasan di Lokasi (DP → Lunas)</p>
                                <p class="text-xs text-[#7A5912] tabular-nums" x-text="'Sisa tagihan: ' + window.formatRupiah(selectedBooking.remainingAmount)"></p>
                            </div>
                            <button type="button" @click="recordSettlement()"
                                    class="px-3.5 py-2 bg-[#113D25] text-[#F6EBD0] rounded-[3px] hover:bg-[#0B2B1A] text-xs uppercase tracking-wider flex-shrink-0"
                                    style="font-weight: 700;">
                                Catat Pelunasan
                            </button>
                        </div>
                    </template>

                    {{-- Tombol Verifikasi Terima / Tolak --}}
                    <template x-if="selectedBooking.status === 'menunggu_verifikasi'">
                        <div class="space-y-3 pt-1">
                            <div>
                                <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Catatan (opsional untuk penolakan)</label>
                                <textarea x-model="adminNotes" rows="2" placeholder="Tulis alasan jika menolak..."
                                          class="w-full px-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white resize-none text-sm"></textarea>
                            </div>
                            <div class="flex gap-2.5">
                                <button type="button" @click="verifyAction('reject')"
                                        class="flex-1 flex items-center justify-center gap-2 py-2.5 bg-[#FDECEC] border border-[#F2BCBC] text-[#A82828] rounded-[3px] hover:bg-[#FADADA] transition-colors text-sm" style="font-weight: 700;">
                                    <x-icon name="x-circle" class="w-4 h-4" />Tolak
                                </button>
                                <button type="button" @click="verifyAction('approve')"
                                        class="flex-1 flex items-center justify-center gap-2 py-2.5 bg-[#0B2B1A] text-[#F6EBD0] rounded-[3px] hover:bg-[#14452B] transition-colors text-sm" style="font-weight: 700;">
                                    <x-icon name="check-circle" class="w-4 h-4" />Terima
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function adminBookingsManager(initialBookings) {
    return {
        bookings: initialBookings,
        search: '',
        filterStatus: '',
        filterPayment: '',
        filterCourt: '',
        selectedBooking: null,
        adminNotes: '',

        uniqueCourts() {
            return [...new Set(this.bookings.map(b => b.courtName))];
        },

        filteredBookings() {
            const q = this.search.toLowerCase();
            return this.bookings.filter(b => {
                const matchSearch = !q || b.customerName.toLowerCase().includes(q) || b.code.toLowerCase().includes(q);
                const matchStatus = !this.filterStatus || b.status === this.filterStatus;
                const matchPayment = !this.filterPayment || (b.paymentStatus || 'belum_bayar') === this.filterPayment;
                const matchCourt = !this.filterCourt || b.courtName === this.filterCourt;
                return matchSearch && matchStatus && matchPayment && matchCourt;
            });
        },

        openDetail(booking) {
            this.selectedBooking = booking;
            this.adminNotes = '';
        },

        syncSidebarBadge() {
            const count = this.bookings.filter(b => b.status === 'menunggu_verifikasi').length;
            this.$dispatch('pending-count-updated', { count });
        },

        verifyAction(action) {
            if (!this.selectedBooking) return;
            const target = this.bookings.find(b => b.id === this.selectedBooking.id);
            if (!target) return;
            if (action === 'approve') {
                target.status = 'dikonfirmasi';
            } else {
                target.status = 'dibatalkan';
                if (this.adminNotes.trim()) target.adminNotes = this.adminNotes.trim();
            }
            this.syncSidebarBadge();
            this.selectedBooking = null;
        },

        recordSettlement() {
            if (!this.selectedBooking) return;
            const target = this.bookings.find(b => b.id === this.selectedBooking.id);
            if (!target) return;
            target.paymentStatus = 'lunas';
            target.paidAmount = target.totalPrice;
            target.remainingAmount = 0;
            target.status = 'dikonfirmasi';
            target.adminNotes = 'Pelunasan sisa DP telah dicatat oleh admin.';
            this.selectedBooking = { ...target };
            this.syncSidebarBadge();
        },

        bookingLabel(s) {
            return {
                menunggu_pembayaran: 'Menunggu Pembayaran',
                menunggu_verifikasi: 'Menunggu Verifikasi',
                dikonfirmasi: 'Dikonfirmasi',
                selesai: 'Selesai',
                dibatalkan: 'Dibatalkan',
            }[s] || s;
        },

        bookingBadgeClass(s) {
            return {
                menunggu_pembayaran: 'bg-[#FEF6E0] text-[#9A6E12] border-[#E8C872]',
                menunggu_verifikasi: 'bg-[#EBF3F8] text-[#1D5477] border-[#BBD4E5]',
                dikonfirmasi: 'bg-[#E7F3EC] text-[#114A2B] border-[#B4D8C1]',
                selesai: 'bg-[#ECEEEB] text-[#455049] border-[#D1D6CF]',
                dibatalkan: 'bg-[#FDECEC] text-[#A82828] border-[#F2BCBC]',
            }[s] || 'bg-[#ECEEEB] text-[#455049] border-[#D1D6CF]';
        },

        paymentLabel(p) {
            return { belum_bayar: 'Belum Bayar', dp: 'DP (50%)', lunas: 'Lunas' }[p] || 'Belum Bayar';
        },

        paymentBadgeClass(p) {
            return {
                belum_bayar: 'bg-[#FDECEC] text-[#A82828] border-[#F2BCBC]',
                dp: 'bg-[#FEF6E0] text-[#9A6E12] border-[#E8C872]',
                lunas: 'bg-[#E7F3EC] text-[#114A2B] border-[#B4D8C1]',
            }[p] || 'bg-[#FDECEC] text-[#A82828] border-[#F2BCBC]';
        }
    };
}
</script>
@endpush
