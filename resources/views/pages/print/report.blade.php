<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Pendapatan &amp; Okupansi — {{ $gor['name'] }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 11mm 16mm;

            @bottom-right {
                color: #526158;
                content: "Halaman " counter(page) " dari " counter(pages);
                font-size: 8pt;
            }
        }

        * { box-sizing: border-box; }
        body { color: #18251d; font: 10pt Arial, sans-serif; margin: 0; }
        .toolbar { display: flex; justify-content: flex-end; margin: 0 auto 16px; max-width: 1100px; }
        .toolbar button { background: #0b2b1a; border: 0; color: #fff; cursor: pointer; padding: 10px 16px; }
        .document { margin: 0 auto; max-width: 1100px; }
        .letterhead { border-bottom: 2px solid #0b2b1a; margin-bottom: 16px; padding-bottom: 12px; text-align: center; }
        .letterhead h1 { font-size: 18pt; letter-spacing: .04em; margin: 0 0 5px; text-transform: uppercase; }
        .letterhead p { color: #526158; margin: 2px 0; }
        h2 { font-size: 13pt; margin: 0 0 4px; }
        h3 { font-size: 10pt; margin: 0 0 8px; text-transform: uppercase; }
        .period { margin: 14px 0; text-align: center; }
        .summary { display: flex; gap: 12px; margin-bottom: 16px; }
        .summary-card { border: 1px solid #cdd5ce; flex: 1; padding: 10px 12px; }
        .summary-label { color: #526158; font-size: 8pt; text-transform: uppercase; }
        .summary-value { font-size: 14pt; font-weight: bold; margin-top: 4px; }
        .section { margin: 16px 0; }
        .note { color: #526158; font-size: 8pt; margin: -3px 0 8px; }
        table { border-collapse: collapse; table-layout: auto; width: 100%; }
        thead { display: table-header-group; }
        tfoot { display: table-row-group; }
        th, td { border: 1px solid #cdd5ce; padding: 6px 7px; text-align: left; vertical-align: top; }
        th { background: #edf1ed; font-size: 8pt; text-transform: uppercase; }
        td { font-size: 8.5pt; }
        tr { break-inside: avoid; page-break-inside: avoid; }
        .number { text-align: right; white-space: nowrap; }
        .muted { color: #526158; }
        .footer-note { border-top: 1px solid #cdd5ce; color: #526158; font-size: 8pt; margin-top: 18px; padding-top: 8px; }

        @media print {
            .toolbar { display: none !important; }
            .document { max-width: none; }
            body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>

    <main class="document">
        <header class="letterhead">
            <h1>{{ $gor['name'] }}</h1>
            <p>{{ $gor['address'] }}</p>
            <p>{{ $gor['phone'] }} · {{ $gor['email'] }}</p>
        </header>

        <section class="period">
            <h2>Laporan Pendapatan &amp; Okupansi</h2>
            <p>Periode: <strong>{{ $periodLabel }}</strong></p>
        </section>

        <section class="summary" aria-label="Ringkasan laporan">
            <div class="summary-card">
                <div class="summary-label">Total Pendapatan Lunas</div>
                <div class="summary-value">{{ \App\Services\GorService::formatCurrency($totalPaidRevenue) }}</div>
                <div class="muted">Dihitung berdasarkan waktu transaksi <code>paid_at</code>.</div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Jumlah Transaksi Lunas</div>
                <div class="summary-value">{{ number_format($transactionCount, 0, ',', '.') }}</div>
                <div class="muted">Dibuat pada {{ $generatedAt }}.</div>
            </div>
        </section>

        <section class="section">
            <h3>Okupansi per Lapangan</h3>
            <p class="note">{{ $occupancyNote }} Kapasitas dihitung dari jam operasional 07.00–22.00 WIB.</p>
            <table>
                <thead>
                    <tr>
                        <th>Lapangan</th>
                        <th class="number">Jam Terisi</th>
                        <th class="number">Kapasitas Jam</th>
                        <th class="number">Tingkat Okupansi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($occupancy as $court)
                        <tr>
                            <td>{{ $court['name'] }}</td>
                            <td class="number">{{ number_format($court['occupiedHours'], 1, ',', '.') }} jam</td>
                            <td class="number">{{ number_format($court['capacityHours'], 0, ',', '.') }} jam</td>
                            <td class="number">{{ number_format($court['percentage'], 1, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Belum ada data lapangan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="section">
            <h3>Rincian Transaksi Lunas</h3>
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Booking</th>
                        <th>Pelanggan</th>
                        <th>Lapangan</th>
                        <th>Jadwal Main</th>
                        <th>Metode</th>
                        <th>Waktu Pembayaran</th>
                        <th class="number">Nominal</th>
                        <th>Status Booking</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        @php
                            $method = match ($transaction['channel']) {
                                'qris', 'other_qris' => 'QRIS',
                                'gopay' => 'GoPay',
                                'shopeepay' => 'ShopeePay',
                                'bank_transfer' => 'Transfer Bank (VA)',
                                'echannel' => 'Mandiri Bill',
                                'credit_card' => 'Kartu Kredit',
                                'cstore' => 'Gerai Retail',
                                'cash' => 'Tunai Kasir',
                                'manual_transfer' => 'Transfer Manual (riwayat lama)',
                                default => strtoupper(str_replace('_', ' ', (string) $transaction['channel'])),
                            };
                            $status = match ($transaction['bookingStatus']) {
                                'menunggu_pembayaran' => 'Menunggu Pembayaran',
                                'menunggu_verifikasi' => 'Menunggu Verifikasi',
                                'dikonfirmasi' => 'Dikonfirmasi',
                                'selesai' => 'Selesai',
                                'dibatalkan' => 'Dibatalkan',
                                default => $transaction['bookingStatus'],
                            };
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $transaction['bookingCode'] }}</td>
                            <td>{{ $transaction['customerName'] }}<br><span class="muted">{{ $transaction['customerEmail'] }}</span></td>
                            <td>{{ $transaction['courtName'] }}</td>
                            <td>
                                {{ $transaction['bookingDate'] ? \App\Services\GorService::formatDateIndo($transaction['bookingDate']) : '-' }}<br>
                                {{ \App\Services\GorService::formatTime($transaction['startHour']) }}–{{ \App\Services\GorService::formatTime($transaction['endHour']) }} WIB
                            </td>
                            <td>{{ $method }}</td>
                            <td>{{ $transaction['paidAt'] ?? '-' }} WIB</td>
                            <td class="number">{{ \App\Services\GorService::formatCurrency($transaction['amount']) }}</td>
                            <td>{{ $status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9">Tidak ada transaksi lunas pada periode ini.</td></tr>
                    @endforelse
                </tbody>
                @if(count($transactions) > 0)
                    <tfoot>
                        <tr>
                            <th colspan="7" class="number">Total Pendapatan</th>
                            <th class="number">{{ \App\Services\GorService::formatCurrency($totalPaidRevenue) }}</th>
                            <th></th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </section>

        <p class="footer-note">Dokumen ini dibuat otomatis oleh sistem {{ $gor['name'] }} pada {{ $generatedAt }}.</p>
    </main>
</body>
</html>
