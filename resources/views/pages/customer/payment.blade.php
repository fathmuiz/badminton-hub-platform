@extends('layouts.customer')

@section('title', 'Konfirmasi Pembayaran — Hall GOR Badminton Lebah')

@section('content')
<div class="max-w-2xl mx-auto">
    <a href="{{ route('customer.history') }}" class="inline-flex items-center gap-2 text-[#526158] hover:text-[#0B2B1A] mb-6 transition-colors text-sm">
        <x-icon name="arrow-left" class="w-4 h-4" />Kembali ke Riwayat
    </a>

    @if(!$booking)
        <div class="text-center py-20 bg-white border border-[#DCE1DB] rounded-[3px]">
            <p class="text-[#526158]">Booking tidak ditemukan.</p>
            <a href="{{ route('customer.history') }}" class="text-[#113D25] mt-2 inline-block hover:underline text-sm" style="font-weight: 600;">Kembali ke Riwayat</a>
        </div>
    @elseif($booking['status'] !== 'menunggu_pembayaran')
        <div class="text-center py-20 bg-white border border-[#DCE1DB] rounded-[3px]">
            <x-icon name="check-circle" class="w-14 h-14 text-[#114A2B] mx-auto mb-4" />
            <h2 style="font-weight: 700;" class="text-[#101D16]">Pembayaran Sudah Diproses</h2>
            <p class="text-[#526158] mt-2 text-sm">Status booking: {{ str_replace('_', ' ', $booking['status']) }}</p>
            <a href="{{ route('customer.history.detail', $booking['id']) }}" class="text-[#113D25] mt-4 inline-block hover:underline text-sm" style="font-weight: 600;">Lihat Detail Booking</a>
        </div>
    @else
        <div x-data="paymentFlow({ totalPrice: {{ (int) $booking['totalPrice'] }}, accountNumber: '{{ $bank['accountNumber'] }}' })">
            <h1 class="text-[#101D16] mb-1.5 tracking-tight" style="font-weight: 800; font-size: 1.75rem;">Konfirmasi Pembayaran</h1>
            <p class="text-[#526158] mb-8 text-sm">Pilih skema pembayaran (DP 50% atau Lunas), transfer sesuai nominal, dan unggah bukti bayar Anda.</p>

            {{-- Stepper 3 Langkah --}}
            <div class="flex items-center gap-2 mb-8">
                @foreach(['Booking Dibuat', 'Pilih Skema & Transfer', 'Upload Bukti'] as $i => $step)
                    <div class="flex items-center gap-2 flex-1">
                        <div class="w-7 h-7 rounded-[2px] flex items-center justify-center text-xs flex-shrink-0 tabular-nums {{ $i <= 1 ? 'bg-[#0B2B1A] text-[#E8BC52]' : 'bg-[#E4E7E1] text-[#526158]' }}" style="font-weight: 800;">
                            0{{ $i + 1 }}
                        </div>
                        <span class="text-xs hidden sm:block {{ $i <= 1 ? 'text-[#0B2B1A]' : 'text-[#8A988F]' }}" style="font-weight: {{ $i <= 1 ? '700' : '500' }};">
                            {{ $step }}
                        </span>
                        @if($i < 2)
                            <div class="h-px flex-1 bg-[#DCE1DB]"></div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Booking Summary --}}
            <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5">
                <h2 class="text-[#101D16] mb-4 text-xs uppercase tracking-wider" style="font-weight: 800;">Detail Booking</h2>
                <div class="space-y-2.5 text-sm">
                    <div class="flex justify-between">
                        <span class="text-[#526158]">Kode Booking</span>
                        <span style="font-weight: 600;" class="text-[#101D16] font-mono">{{ $booking['code'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#526158]">Lapangan</span>
                        <span style="font-weight: 600;" class="text-[#101D16]">{{ $booking['courtName'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#526158]">Tanggal</span>
                        <span style="font-weight: 600;" class="text-[#101D16]">{{ \App\Services\DummyDataService::formatDateIndo($booking['date']) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#526158]">Jam</span>
                        <span style="font-weight: 600;" class="text-[#101D16] tabular-nums">
                            {{ \App\Services\DummyDataService::formatTime($booking['startHour']) }} – {{ \App\Services\DummyDataService::formatTime($booking['endHour']) }} WIB
                        </span>
                    </div>
                    <hr class="border-[#ECEEEB] my-1" />
                    <div class="flex justify-between items-baseline">
                        <span style="font-weight: 700;" class="text-[#101D16]">Total Harga Sewa</span>
                        <span class="tabular-nums text-[#0B2B1A]" style="font-weight: 800; font-size: 1.15rem;">
                            {{ \App\Services\DummyDataService::formatCurrency($booking['totalPrice']) }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Skema Pembayaran: DP 50% atau Lunas 100% --}}
            <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5">
                <h2 class="text-[#101D16] mb-4 text-xs uppercase tracking-wider" style="font-weight: 800;">Pilih Skema Pembayaran</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                    <button type="button" @click="scheme = 'dp'"
                            :class="scheme === 'dp' ? 'border-2 border-[#0B2B1A] bg-[#F2F8F4]' : 'border border-[#CFD6CE] bg-[#FAFAF8] hover:border-[#113D25]'"
                            class="p-4 rounded-[3px] text-left transition-colors">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm text-[#101D16]" style="font-weight: 700;">Bayar DP (50%)</span>
                            <span class="px-2 py-0.5 rounded-[2px] text-[10px] uppercase tracking-wider bg-[#FEF6E0] text-[#9A6E12] border border-[#E8C872]" style="font-weight: 700;">Uang Muka</span>
                        </div>
                        <p class="text-lg text-[#0B2B1A] tabular-nums" style="font-weight: 800;" x-text="window.formatRupiah(dpAmount())"></p>
                        <p class="text-xs text-[#526158] mt-1">Sisa 50% dilunasi di kasir GOR saat datang.</p>
                    </button>

                    <button type="button" @click="scheme = 'lunas'"
                            :class="scheme === 'lunas' ? 'border-2 border-[#0B2B1A] bg-[#F2F8F4]' : 'border border-[#CFD6CE] bg-[#FAFAF8] hover:border-[#113D25]'"
                            class="p-4 rounded-[3px] text-left transition-colors">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm text-[#101D16]" style="font-weight: 700;">Bayar Lunas (100%)</span>
                            <span class="px-2 py-0.5 rounded-[2px] text-[10px] uppercase tracking-wider bg-[#E7F3EC] text-[#114A2B] border border-[#B4D8C1]" style="font-weight: 700;">Penuh</span>
                        </div>
                        <p class="text-lg text-[#0B2B1A] tabular-nums" style="font-weight: 800;" x-text="window.formatRupiah(totalPrice)"></p>
                        <p class="text-xs text-[#526158] mt-1">Tanpa sisa tagihan di lokasi bermain.</p>
                    </button>
                </div>

                <div class="bg-[#F6F5F0] border border-[#DCE1DB] rounded-[3px] p-4 grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-xs text-[#526158]">Nominal Transfer Sekarang</p>
                        <p class="text-[#0B2B1A] tabular-nums text-base" style="font-weight: 800;" x-text="window.formatRupiah(transferAmount())"></p>
                    </div>
                    <div>
                        <p class="text-xs text-[#526158]">Sisa Pelunasan di GOR</p>
                        <p class="tabular-nums text-base" :class="remainingAmount() > 0 ? 'text-[#9A6E12]' : 'text-[#114A2B]'" style="font-weight: 800;" x-text="window.formatRupiah(remainingAmount())"></p>
                    </div>
                </div>
            </div>

            {{-- Bank info --}}
            <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5">
                <h2 class="text-[#101D16] mb-4 text-xs uppercase tracking-wider" style="font-weight: 800;">Transfer ke Rekening Resmi</h2>
                <div class="bg-[#F6F5F0] border border-[#DCE1DB] rounded-[3px] p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[#526158] text-xs">Bank &amp; Cabang</p>
                            <p style="font-weight: 700;" class="text-[#101D16] text-sm">{{ $bank['bankName'] }} — {{ $bank['branchName'] }}</p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[#526158] text-xs">No. Rekening</p>
                            <p style="font-weight: 700;" class="text-[#101D16] text-sm tabular-nums">{{ $bank['accountNumber'] }}</p>
                        </div>
                        <button type="button" @click="copyText(accountNumber, 'account')"
                                :class="copied === 'account' ? 'bg-[#113D25] text-[#F6EBD0]' : 'bg-white border border-[#CFD6CE] text-[#101D16] hover:border-[#113D25]'"
                                class="flex items-center gap-1 px-3 py-1.5 rounded-[2px] text-xs transition-colors" style="font-weight: 600;">
                            <template x-if="copied === 'account'">
                                <span class="inline-flex items-center gap-1"><x-icon name="check-circle" class="w-3 h-3" />Disalin</span>
                            </template>
                            <template x-if="copied !== 'account'">
                                <span class="inline-flex items-center gap-1"><x-icon name="copy" class="w-3 h-3" />Salin</span>
                            </template>
                        </button>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[#526158] text-xs">Atas Nama</p>
                            <p style="font-weight: 700;" class="text-[#101D16] text-sm">{{ $bank['accountName'] }}</p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[#526158] text-xs">Jumlah Transfer (<span x-text="scheme === 'dp' ? 'DP 50%' : 'Lunas 100%'"></span>)</p>
                            <p style="font-weight: 800;" class="text-[#0B2B1A] text-sm tabular-nums" x-text="window.formatRupiah(transferAmount())"></p>
                        </div>
                        <button type="button" @click="copyText(String(transferAmount()), 'amount')"
                                :class="copied === 'amount' ? 'bg-[#113D25] text-[#F6EBD0]' : 'bg-white border border-[#CFD6CE] text-[#101D16] hover:border-[#113D25]'"
                                class="flex items-center gap-1 px-3 py-1.5 rounded-[2px] text-xs transition-colors" style="font-weight: 600;">
                            <template x-if="copied === 'amount'">
                                <span class="inline-flex items-center gap-1"><x-icon name="check-circle" class="w-3 h-3" />Disalin</span>
                            </template>
                            <template x-if="copied !== 'amount'">
                                <span class="inline-flex items-center gap-1"><x-icon name="copy" class="w-3 h-3" />Salin</span>
                            </template>
                        </button>
                    </div>
                </div>
                <div class="mt-4 bg-[#FEF6E0] border border-[#E8C872] rounded-[3px] p-3 text-xs text-[#7A5912] flex items-start gap-2">
                    <x-icon name="alert-circle" class="w-4 h-4 flex-shrink-0 mt-0.5 text-[#B8861E]" />
                    <span>Transfer sesuai nominal skema yang dipilih. Booking akan diverifikasi admin setelah bukti diterima.</span>
                </div>
            </div>

            {{-- Upload Bukti --}}
            <form method="POST" action="{{ route('customer.payment.store', $booking['id']) }}" @submit="handleSubmit($event)">
                @csrf
                <input type="hidden" name="payment_scheme" :value="scheme">

                <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-6">
                    <h2 class="text-[#101D16] mb-4 text-xs uppercase tracking-wider" style="font-weight: 800;">Upload Bukti Pembayaran</h2>

                    <div x-show="!fileName"
                         @dragover.prevent="dragOver = true"
                         @dragleave="dragOver = false"
                         @drop.prevent="dragOver = false; handleDrop($event)"
                         @click="$refs.fileInput.click()"
                         :class="dragOver ? 'border-[#113D25] bg-[#E7F3EC]/50' : 'border-[#CFD6CE] hover:border-[#113D25] hover:bg-[#FAFAF8]'"
                         class="border-2 border-dashed rounded-[3px] p-10 text-center cursor-pointer transition-colors">
                        <x-icon name="upload" class="w-9 h-9 text-[#8A988F] mx-auto mb-3" />
                        <p style="font-weight: 600;" class="text-[#101D16] text-sm">Drag &amp; drop atau klik untuk memilih file</p>
                        <p class="text-[#526158] text-xs mt-1">Format JPG, PNG, atau PDF • Maksimal 2MB</p>
                    </div>

                    <div x-show="fileName" x-cloak class="border border-[#CFD6CE] rounded-[3px] p-4 bg-[#FAFAF8]">
                        <template x-if="previewUrl">
                            <img :src="previewUrl" alt="Preview Bukti Bayar" class="w-full max-h-56 object-contain rounded-[2px] mb-3 bg-white border border-[#ECEEEB]" />
                        </template>
                        <template x-if="!previewUrl">
                            <div class="flex items-center gap-3 mb-3">
                                <x-icon name="file-text" class="w-8 h-8 text-[#113D25]" />
                                <span class="text-[#101D16] text-sm" x-text="fileName"></span>
                            </div>
                        </template>
                        <div class="flex items-center justify-between">
                            <span class="text-[#114A2B] flex items-center gap-1.5 text-sm" style="font-weight: 600;">
                                <x-icon name="check-circle" class="w-4 h-4" />
                                <span x-text="fileName + ' (' + fileSizeLabel + ') siap dikirim'"></span>
                            </span>
                            <button type="button" @click="clearFile()" class="text-[#526158] hover:text-[#A82828] transition-colors">
                                <x-icon name="x" class="w-5 h-5" />
                            </button>
                        </div>
                    </div>

                    <input x-ref="fileInput" type="file" accept="image/jpeg,image/png,application/pdf" class="hidden" @change="handleInput($event)" />
                    <p x-show="error" x-cloak x-text="error" class="text-[#A82828] text-sm mt-2"></p>
                </div>

                <button type="submit" :disabled="!fileName || uploading"
                        class="w-full bg-[#0B2B1A] text-[#F6EBD0] py-3.5 rounded-[3px] hover:bg-[#14452B] transition-colors disabled:opacity-50 text-sm uppercase tracking-wide"
                        style="font-weight: 700;">
                    <span x-text="uploading ? 'Mengirim Bukti...' : 'Kirim Bukti Pembayaran (' + window.formatRupiah(transferAmount()) + ')'"></span>
                </button>
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function paymentFlow({ totalPrice, accountNumber }) {
    return {
        totalPrice,
        accountNumber,
        scheme: 'lunas', // 'dp' | 'lunas'
        copied: null,
        fileName: '',
        fileSizeLabel: '',
        previewUrl: null,
        dragOver: false,
        uploading: false,
        error: '',

        dpAmount() {
            return Math.round(this.totalPrice * 0.5);
        },

        transferAmount() {
            return this.scheme === 'dp' ? this.dpAmount() : this.totalPrice;
        },

        remainingAmount() {
            return Math.max(0, this.totalPrice - this.transferAmount());
        },

        copyText(text, key) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).catch(() => {});
            }
            this.copied = key;
            setTimeout(() => { this.copied = null; }, 2000);
        },

        handleDrop(e) {
            const f = e.dataTransfer?.files?.[0];
            if (f) this.processFile(f);
        },

        handleInput(e) {
            const f = e.target?.files?.[0];
            if (f) this.processFile(f);
        },

        processFile(file) {
            const allowed = ['image/jpeg', 'image/png', 'application/pdf'];
            if (!allowed.includes(file.type)) {
                this.error = 'Format file harus JPG, PNG, atau PDF';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                this.error = 'Ukuran file maksimal 2MB';
                return;
            }
            this.error = '';
            this.fileName = file.name;
            this.fileSizeLabel = (file.size / 1024).toFixed(0) + ' KB';

            if (file.type !== 'application/pdf') {
                const reader = new FileReader();
                reader.onload = ev => { this.previewUrl = ev.target?.result || null; };
                reader.readAsDataURL(file);
            } else {
                this.previewUrl = null;
            }
        },

        clearFile() {
            this.fileName = '';
            this.fileSizeLabel = '';
            this.previewUrl = null;
            if (this.$refs.fileInput) this.$refs.fileInput.value = '';
        },

        handleSubmit(e) {
            if (!this.fileName) {
                e.preventDefault();
                this.error = 'Harap upload bukti pembayaran terlebih dahulu';
                return;
            }
            this.uploading = true;
        }
    };
}
</script>
@endpush
