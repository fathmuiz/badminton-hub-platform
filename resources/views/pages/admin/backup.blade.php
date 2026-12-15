@extends('layouts.admin')

@section('title', 'Backup & Restore Database — Panel Admin Lebah Badminton')

@section('content')
<div>
    <div class="mb-6">
        <p class="text-[#B8861E] text-xs uppercase tracking-[0.18em] mb-1" style="font-weight: 700;">Keamanan &amp; Pemulihan Data</p>
        <h1 style="font-weight: 800; font-size: 1.65rem;" class="text-[#101D16] tracking-tight">Backup Database</h1>
        <p class="text-[#526158] text-sm">Arsip mencakup seluruh tabel, struktur kolom/index/relasi, dan seluruh baris database. File disimpan privat di server dan langsung diunduh ke perangkat admin.</p>
    </div>

    @if(session('success_message'))
        <div class="bg-[#E7F3EC] border border-[#B4D8C1] rounded-[3px] p-4 mb-5 text-[#114A2B] text-sm">
            {{ session('success_message') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-[#FDECEC] border border-[#F2BCBC] rounded-[3px] p-4 mb-5 text-[#A82828] text-sm space-y-1" role="alert">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
        <div class="bg-[#0B2B1A] border border-[#D9A736]/35 rounded-[3px] p-6 text-white">
            <p class="text-[#E8BC52] text-xs uppercase tracking-wider mb-3" style="font-weight: 700;">Backup Terakhir</p>
            <p class="text-white text-sm font-semibold">{{ $backups[0]['createdAt'] ?? 'Belum ada backup' }}</p>
            <div class="bg-[#071D11]/80 border border-white/10 rounded-[3px] p-3.5 mt-4 text-xs space-y-2 text-[#DCE5DF]">
                <div class="flex justify-between gap-3"><span class="text-[#9FB2A7]">File</span><span class="font-mono break-all text-right">{{ $backups[0]['filename'] ?? '-' }}</span></div>
                <div class="flex justify-between"><span class="text-[#9FB2A7]">Ukuran</span><span>{{ $backups[0]['size'] ?? '-' }}</span></div>
                <div class="flex justify-between"><span class="text-[#9FB2A7]">Dibuat oleh</span><span>{{ $backups[0]['createdBy'] ?? '-' }}</span></div>
            </div>
        </div>

        <section class="lg:col-span-2 bg-white border border-[#DCE1DB] rounded-[3px] p-6">
            <h2 class="text-[#101D16] text-xs uppercase tracking-wider mb-3" style="font-weight: 800;">Unduh Backup Penuh</h2>
            <p class="text-[#526158] text-sm mb-5">Backup JSON terstruktur bernama <code>backup_gor_lebah_YYYY-MM-DD_HH-ii-ss.json</code>. Arsip menyimpan seluruh tabel yang terpasang, termasuk users, lapangan, booking, transaksi pembayaran, migrasi, dan tabel sistem lainnya.</p>
            <form method="POST" action="{{ route('admin.backup.export') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 bg-[#0B2B1A] text-[#F6EBD0] px-5 py-3 rounded-[3px] hover:bg-[#14452B] transition-colors text-xs uppercase tracking-wider" style="font-weight: 700;">
                    <x-icon name="download" class="w-4 h-4 text-[#E8BC52]" />Unduh Backup Database (.JSON)
                </button>
            </form>
        </section>
    </div>

    <section class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-6">
        <div class="max-w-3xl">
            <h2 class="text-[#101D16] text-xs uppercase tracking-wider mb-2" style="font-weight: 800;">Restore Database</h2>
            <p class="text-sm text-[#A82828] mb-4" style="font-weight: 700;">Peringatan: restore akan mengganti seluruh isi database aktif. Safety backup otomatis dibuat sebelum data diganti. Restore hanya menerima arsip JSON aplikasi yang valid; nama/jenis database serta struktur tabelnya harus cocok dengan database aktif.</p>
            <form method="POST" action="{{ route('admin.backup.restore') }}" enctype="multipart/form-data" onsubmit="return confirm('Restore akan menimpa seluruh data database aktif. Safety backup dibuat terlebih dahulu. Lanjutkan?');" class="space-y-4">
                @csrf
                <div>
                    <label for="backup_file" class="block text-[#101D16] text-sm mb-1.5" style="font-weight: 700;">Pilih file backup JSON</label>
                    <input id="backup_file" name="backup_file" type="file" accept=".json,application/json" required class="block w-full text-sm text-[#526158] file:mr-3 file:rounded-[3px] file:border-0 file:bg-[#EEF1EC] file:px-4 file:py-2 file:text-[#0B2B1A]" />
                    <p class="text-xs text-[#526158] mt-1">Maksimal 500 MB. File diperiksa checksum, versi, daftar tabel, kolom, index, dan foreign key sebelum restore.</p>
                </div>
                <div>
                    <label for="confirmation" class="block text-[#101D16] text-sm mb-1.5" style="font-weight: 700;">Ketik <code>RESTORE</code> untuk mengonfirmasi</label>
                    <input id="confirmation" name="confirmation" type="text" autocomplete="off" required pattern="RESTORE" class="w-full max-w-xs px-3 py-2 border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-sm" />
                </div>
                <button type="submit" class="inline-flex items-center gap-2 bg-[#A82828] text-white px-5 py-3 rounded-[3px] hover:bg-[#8E2020] transition-colors text-xs uppercase tracking-wider" style="font-weight: 800;">
                    <x-icon name="database" class="w-4 h-4" />Restore Database
                </button>
            </form>
        </div>
    </section>

    <section class="bg-white border border-[#DCE1DB] rounded-[3px] overflow-hidden">
        <div class="p-5 border-b border-[#DCE1DB] flex items-center justify-between">
            <h2 class="text-[#101D16] text-xs uppercase tracking-wider" style="font-weight: 800;">Riwayat Backup Database</h2>
            <span class="text-xs text-[#526158]">{{ count($backups) }} arsip tercatat</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#F6F5F0] border-b border-[#DCE1DB]">
                    <tr>
                        @foreach(['Nama File', 'Format', 'Cakupan', 'Ukuran', 'Dibuat Oleh', 'Waktu', 'Status', 'Unduh'] as $heading)
                            <th class="px-4 py-3 text-left text-[#526158] text-[11px] uppercase tracking-wider" style="font-weight: 700;">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($backups as $backup)
                        <tr class="border-b border-[#ECEEEB] {{ $loop->even ? 'bg-[#FAFAF8]' : 'bg-white' }}">
                            <td class="px-4 py-3 text-xs font-mono text-[#101D16]">{{ $backup['filename'] }}</td>
                            <td class="px-4 py-3 text-xs uppercase">{{ $backup['format'] }}</td>
                            <td class="px-4 py-3 text-xs text-[#526158]">{{ $backup['tables'] }}</td>
                            <td class="px-4 py-3 text-xs text-[#101D16]">{{ $backup['size'] }}</td>
                            <td class="px-4 py-3 text-xs text-[#526158]">{{ $backup['createdBy'] }}</td>
                            <td class="px-4 py-3 text-xs text-[#526158]">{{ $backup['createdAt'] }}</td>
                            <td class="px-4 py-3 text-xs text-[#114A2B]">{{ $backup['status'] }}</td>
                            <td class="px-4 py-3">
                                @if($backup['downloadUrl'])
                                    <a href="{{ $backup['downloadUrl'] }}" class="inline-flex items-center gap-1 text-[#113D25] text-xs hover:underline" style="font-weight: 700;">
                                        <x-icon name="download" class="w-3.5 h-3.5" />Unduh
                                    </a>
                                @else
                                    <span class="text-xs text-[#8A988F]">File tidak tersedia</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-sm text-[#526158]">Belum ada arsip backup.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
