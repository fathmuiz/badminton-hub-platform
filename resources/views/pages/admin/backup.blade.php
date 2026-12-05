@extends('layouts.admin')

@section('title', 'Backup Data — Panel Admin & Owner Lebah Badminton')

@section('content')
@php
    $actorName = $currentUser['name'] ?? 'Admin Lebah Badminton';
@endphp

<div x-data="adminBackupPage({
        initialBackups: @js($backups),
        snapshotData: @js(['gor' => $gor, 'courts' => $courts, 'customers' => $users, 'bookings' => $bookings]),
        actorName: @js($actorName)
    })">
    <div class="mb-6">
        <p class="text-[#B8861E] text-xs uppercase tracking-[0.18em] mb-1" style="font-weight: 700;">Keamanan &amp; Pemulihan Data</p>
        <h1 style="font-weight: 800; font-size: 1.65rem;" class="text-[#101D16] tracking-tight">Backup Data</h1>
        <p class="text-[#526158] text-sm">Cadangkan data operasional Hall GOR Badminton Lebah ke file JSON atau SQL (simulasi tahap frontend).</p>
    </div>

    <div x-show="successMsg" x-cloak class="bg-[#E7F3EC] border border-[#B4D8C1] rounded-[3px] p-4 mb-5 text-[#114A2B] text-sm flex items-center gap-2">
        <x-icon name="check-circle" class="w-4 h-4 flex-shrink-0" />
        <span x-text="successMsg"></span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
        {{-- Status Backup Terakhir --}}
        <div class="bg-[#0B2B1A] border border-[#D9A736]/35 rounded-[3px] p-6 text-white">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-[#16472C] border border-[#D9A736]/40 rounded-[2px] flex items-center justify-center">
                    <x-icon name="hard-drive" class="w-5 h-5 text-[#E8BC52]" />
                </div>
                <div>
                    <p class="text-[#E8BC52] text-xs uppercase tracking-wider" style="font-weight: 700;">Status Backup Terakhir</p>
                    <p class="text-white text-sm font-semibold" x-text="backups[0]?.createdAt || '-'"></p>
                </div>
            </div>
            <div class="bg-[#071D11]/80 border border-white/10 rounded-[3px] p-3.5 text-xs space-y-1.5 text-[#DCE5DF]">
                <div class="flex justify-between">
                    <span class="text-[#9FB2A7]">File Terakhir</span>
                    <span class="font-mono text-[#F6EBD0] truncate max-w-[170px]" x-text="backups[0]?.filename || '-'"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#9FB2A7]">Ukuran</span>
                    <span class="tabular-nums" x-text="backups[0]?.size || '-'"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#9FB2A7]">Oleh</span>
                    <span x-text="backups[0]?.createdBy || '-'"></span>
                </div>
            </div>
        </div>

        {{-- Checklist Cakupan Data & Download --}}
        <div class="lg:col-span-2 bg-white border border-[#DCE1DB] rounded-[3px] p-6">
            <h2 class="text-[#101D16] text-xs uppercase tracking-wider mb-4" style="font-weight: 800;">Cakupan Data Backup</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                <template x-for="item in scopes" :key="item.key">
                    <label class="flex items-start gap-3 p-3.5 bg-[#FAFAF8] border border-[#DCE1DB] rounded-[3px] cursor-pointer hover:border-[#113D25] transition-colors">
                        <input type="checkbox" x-model="item.checked" class="mt-0.5 rounded-[2px] accent-[#113D25]" />
                        <div>
                            <p class="text-sm text-[#101D16]" style="font-weight: 700;" x-text="item.label"></p>
                            <p class="text-xs text-[#526158]" x-text="item.desc"></p>
                        </div>
                    </label>
                </template>
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="button" @click="downloadBackup('json')"
                        class="flex items-center gap-2 bg-[#0B2B1A] text-[#F6EBD0] px-5 py-3 rounded-[3px] hover:bg-[#14452B] transition-colors text-xs uppercase tracking-wider"
                        style="font-weight: 700;">
                    <x-icon name="download" class="w-4 h-4 text-[#E8BC52]" />Download Backup (.JSON)
                </button>
                <button type="button" @click="downloadBackup('sql')"
                        class="flex items-center gap-2 bg-[#D9A736] text-[#0B2B1A] px-5 py-3 rounded-[3px] hover:bg-[#E8BC52] transition-colors text-xs uppercase tracking-wider"
                        style="font-weight: 800;">
                    <x-icon name="database" class="w-4 h-4" />Download Backup (.SQL)
                </button>
            </div>
        </div>
    </div>

    {{-- Tabel Riwayat Backup --}}
    <div class="bg-white border border-[#DCE1DB] rounded-[3px] overflow-hidden">
        <div class="p-5 border-b border-[#DCE1DB] flex items-center justify-between">
            <h2 class="text-[#101D16] text-xs uppercase tracking-wider" style="font-weight: 800;">Riwayat Backup Data</h2>
            <span class="text-xs text-[#526158]" x-text="backups.length + ' arsip tercatat'"></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#F6F5F0] border-b border-[#DCE1DB]">
                    <tr>
                        @foreach(['Nama File', 'Format', 'Cakupan Tabel', 'Ukuran', 'Dibuat Oleh', 'Waktu', 'Status'] as $h)
                            <th class="px-4 py-3 text-left text-[#526158] text-[11px] uppercase tracking-wider" style="font-weight: 700;">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(b, i) in backups" :key="b.id">
                        <tr :class="i % 2 === 0 ? 'bg-white' : 'bg-[#FAFAF8]'" class="border-b border-[#ECEEEB]">
                            <td class="px-4 py-3 text-xs font-mono text-[#101D16]" style="font-weight: 600;" x-text="b.filename"></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-[2px] bg-[#EEF1EC] border border-[#CFD6CE] text-[#0B2B1A] text-[11px] uppercase" style="font-weight: 700;" x-text="b.format"></span>
                            </td>
                            <td class="px-4 py-3 text-xs text-[#526158]" x-text="b.tables"></td>
                            <td class="px-4 py-3 text-xs text-[#101D16] tabular-nums" x-text="b.size"></td>
                            <td class="px-4 py-3 text-xs text-[#526158]" x-text="b.createdBy"></td>
                            <td class="px-4 py-3 text-xs text-[#526158] tabular-nums" x-text="b.createdAt"></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-[2px] bg-[#E7F3EC] border border-[#B4D8C1] text-[#114A2B] text-[11px] uppercase" style="font-weight: 700;" x-text="b.status"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function adminBackupPage({ initialBackups, snapshotData, actorName }) {
    return {
        backups: initialBackups,
        snapshotData,
        actorName,
        successMsg: '',
        scopes: [
            { key: 'customers', label: 'Data Pelanggan', desc: 'Akun pelanggan, email, nomor HP', checked: true },
            { key: 'courts', label: 'Data Lapangan', desc: 'Lapangan A, B, C & tarif per jam', checked: true },
            { key: 'bookings', label: 'Data Booking', desc: 'Kode LB-..., jadwal & status reservasi', checked: true },
            { key: 'payments', label: 'Data Pembayaran', desc: 'Riwayat DP 50%, pelunasan & bukti transfer', checked: true },
        ],

        downloadBackup(ext) {
            const selectedScopes = this.scopes.filter(s => s.checked);
            if (selectedScopes.length === 0) {
                alert('Pilih minimal satu cakupan data backup.');
                return;
            }

            const now = new Date();
            const pad = n => String(n).padStart(2, '0');
            const stamp = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`;
            const filename = `lebah_badminton_backup_${stamp}.${ext}`;

            let content = '';
            let mime = 'application/json';

            if (ext === 'json') {
                const payload = {
                    exported_at: now.toISOString(),
                    gor: this.snapshotData.gor,
                    scopes: selectedScopes.map(s => s.key),
                    data: {}
                };
                if (this.scopes[0].checked) payload.data.customers = this.snapshotData.customers;
                if (this.scopes[1].checked) payload.data.courts = this.snapshotData.courts;
                if (this.scopes[2].checked || this.scopes[3].checked) payload.data.bookings = this.snapshotData.bookings;
                content = JSON.stringify(payload, null, 2);
            } else {
                mime = 'application/sql';
                content = `-- Hall GOR Badminton Lebah (Ciledug, Kota Tangerang)\n-- Simulasi Backup SQL (${now.toISOString()})\n-- Cakupan: ${selectedScopes.map(s => s.label).join(', ')}\n\n`;
                content += `-- Jumlah Lapangan: ${this.snapshotData.courts.length}\n-- Jumlah Booking: ${this.snapshotData.bookings.length}\n`;
            }

            const blob = new Blob([content], { type: mime });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);

            const sizeKb = Math.max(12, Math.round(content.length / 1024));
            this.backups.unshift({
                id: 'bkp-' + Date.now(),
                filename,
                format: ext.toUpperCase(),
                size: sizeKb + ' KB',
                tables: selectedScopes.map(s => s.label.replace('Data ', '')).join(', '),
                createdBy: this.actorName,
                createdAt: `${pad(now.getDate())} Des ${now.getFullYear()}, ${pad(now.getHours())}:${pad(now.getMinutes())} WIB`,
                status: 'Berhasil',
            });

            this.successMsg = `Backup ${filename} berhasil dibuat dan diunduh.`;
            setTimeout(() => { this.successMsg = ''; }, 4000);
        }
    };
}
</script>
@endpush
