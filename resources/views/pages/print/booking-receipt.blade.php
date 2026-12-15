<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti Booking {{ $booking->code }} — Hall GOR Badminton Lebah</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm;

            @bottom-right {
                color: #526158;
                content: "Halaman " counter(page) " dari " counter(pages);
                font-size: 8pt;
            }
        }

        * { box-sizing: border-box; }
        body { color: #18251d; font: 11pt Arial, sans-serif; margin: 0; }
        .toolbar { display: flex; justify-content: flex-end; margin: 0 auto 16px; max-width: 720px; }
        .toolbar button { background: #0b2b1a; border: 0; color: #fff; cursor: pointer; padding: 10px 16px; }
        .receipt { border: 1px solid #cdd5ce; margin: 0 auto; max-width: 720px; padding: 28px; }
        .letterhead { border-bottom: 2px solid #0b2b1a; margin-bottom: 22px; padding-bottom: 14px; text-align: center; }
        .letterhead h1 { font-size: 18pt; margin: 0 0 5px; text-transform: uppercase; }
        .letterhead p { color: #526158; font-size: 9pt; margin: 3px 0; }
        h2 { font-size: 15pt; margin: 0; text-align: center; }
        .subtitle { color: #526158; margin: 6px 0 22px; text-align: center; }
        .status { border: 1px solid #9eb9a6; color: #114a2b; font-weight: bold; letter-spacing: .08em; margin: 0 auto 22px; padding: 9px; text-align: center; width: 180px; }
        .code { background: #f2f5f1; font-family: monospace; font-size: 14pt; font-weight: bold; margin: 18px 0; padding: 12px; text-align: center; }
        .details { border-collapse: collapse; width: 100%; }
        .details th, .details td { border-bottom: 1px solid #dce1db; padding: 10px 4px; text-align: left; vertical-align: top; }
        .details th { color: #526158; font-size: 9pt; font-weight: normal; width: 40%; }
        .details td { font-weight: 600; }
        .total { border-top: 2px solid #0b2b1a; font-size: 13pt; font-weight: bold; margin-top: 18px; padding-top: 14px; }
        .note { color: #526158; font-size: 9pt; line-height: 1.5; margin-top: 22px; }
        .signoff { color: #526158; font-size: 9pt; margin-top: 26px; text-align: center; }

        @media print {
            .toolbar { display: none !important; }
            .receipt { border: 0; max-width: none; padding: 0; }
            body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    @php
        $transaction = $booking->paymentTransactions->sortByDesc('id')->first();
        $paymentMethod = match ($transaction?->channel) {
            'qris', 'other_qris' => 'QRIS',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'bank_transfer' => 'Transfer Bank (VA)',
            'echannel' => 'Mandiri Bill',
            'credit_card' => 'Kartu Kredit',
            'cstore' => 'Gerai Retail',
            'cash' => 'Tunai Kasir',
            'manual_transfer' => 'Transfer Manual (riwayat lama)',
            default => $transaction?->channel ? strtoupper(str_replace('_', ' ', (string) $transaction->channel)) : 'Belum dipilih',
        };
        $bookingStatus = $booking->status?->value ?? (string) $booking->status;
        $statusLabel = match ($bookingStatus) {
            'menunggu_pembayaran' => 'MENUNGGU PEMBAYARAN',
            'menunggu_verifikasi' => 'MENUNGGU VERIFIKASI',
            'dikonfirmasi' => 'DIKONFIRMASI',
            'selesai' => 'SELESAI',
            'dibatalkan' => 'DIBATALKAN',
            default => strtoupper(str_replace('_', ' ', $bookingStatus)),
        };
        $isPaid = $transaction?->status === 'paid' || $booking->payment_status?->value === 'lunas';
        $email = $booking->customer_email ?: ($booking->user?->email ?? '-');
        $hours = max(1, (int) $booking->end_hour - (int) $booking->start_hour);
        $hourlyRate = (int) round((int) $booking->total_price / $hours);
        $generatedAt = now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') . ' WIB';
    @endphp

    <div class="toolbar no-print">
        <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>

    <main class="receipt">
        <header class="letterhead">
            <h1>Hall GOR Badminton Lebah</h1>
            <p>Jl. Raden Fatah Gg. Masjid II, Ciledug, Kota Tangerang</p>
            <p>{{ \App\Services\GorService::gorInfo()['phone'] }} · {{ \App\Services\GorService::gorInfo()['email'] }}</p>
        </header>

        <h2>Bukti Booking &amp; Pembayaran</h2>
        <p class="subtitle">Simpan dokumen ini sebagai bukti reservasi lapangan.</p>
        <div class="status">{{ $isPaid ? 'LUNAS' : $statusLabel }}</div>
        <div class="code">{{ $booking->code }}</div>

        <table class="details">
            <tbody>
                <tr><th>Nama Pemesan</th><td>{{ $booking->customer_name }}</td></tr>
                <tr><th>Email Pemesan</th><td>{{ $email }}</td></tr>
                <tr><th>Lapangan</th><td>{{ $booking->court_name }}</td></tr>
                <tr><th>Tanggal Main</th><td>{{ \App\Services\GorService::formatDateIndo($booking->date->format('Y-m-d')) }}</td></tr>
                <tr><th>Jam Main</th><td>{{ \App\Services\GorService::formatTime((int) $booking->start_hour) }}–{{ \App\Services\GorService::formatTime((int) $booking->end_hour) }} WIB ({{ $hours }} jam)</td></tr>
                <tr><th>Metode Pembayaran</th><td>{{ $paymentMethod }}</td></tr>
                <tr><th>Status Pembayaran</th><td>{{ $isPaid ? 'LUNAS' : $statusLabel }}</td></tr>
                <tr><th>Harga per Jam</th><td>{{ \App\Services\GorService::formatCurrency($hourlyRate) }} / jam</td></tr>
                <tr><th>Waktu Pembayaran</th><td>{{ $transaction?->paid_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}{{ $transaction?->paid_at ? ' WIB' : '' }}</td></tr>
            </tbody>
        </table>

        <div class="total">Total: {{ \App\Services\GorService::formatCurrency((int) $booking->total_price) }}</div>
        <p class="note">Dokumen dibuat dari data booking di sistem, bukan tangkapan layar. Status pembayaran mengikuti status transaksi terakhir. Untuk transaksi QRIS atau tunai kasir yang belum dikonfirmasi, bukti ini menampilkan status terkini.</p>
        <p class="signoff">Dicetak pada {{ $generatedAt }}<br>Terima kasih telah memilih {{ \App\Services\GorService::gorInfo()['name'] }}.</p>
    </main>
</body>
</html>
