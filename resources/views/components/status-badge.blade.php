@props([
    'status' => 'menunggu_pembayaran',
    'type' => 'booking', // 'booking' | 'payment'
])

@php
    $bookingConfigs = [
        'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'class' => 'bg-[#FEF6E0] text-[#9A6E12] border-[#E8C872]'],
        'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-[#EBF3F8] text-[#1D5477] border-[#BBD4E5]'],
        'dikonfirmasi' => ['label' => 'Dikonfirmasi', 'class' => 'bg-[#E7F3EC] text-[#114A2B] border-[#B4D8C1]'],
        'selesai' => ['label' => 'Selesai', 'class' => 'bg-[#ECEEEB] text-[#455049] border-[#D1D6CF]'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'bg-[#FDECEC] text-[#A82828] border-[#F2BCBC]'],
    ];

    $paymentConfigs = [
        'belum_bayar' => ['label' => 'Belum Bayar', 'class' => 'bg-[#FDECEC] text-[#A82828] border-[#F2BCBC]'],
        'dp' => ['label' => 'DP (50%)', 'class' => 'bg-[#FEF6E0] text-[#9A6E12] border-[#E8C872]'],
        'lunas' => ['label' => 'Lunas', 'class' => 'bg-[#E7F3EC] text-[#114A2B] border-[#B4D8C1]'],
    ];

    $configs = $type === 'payment' ? $paymentConfigs : $bookingConfigs;
    $config = $configs[$status] ?? ['label' => strtoupper(str_replace('_', ' ', (string) $status)), 'class' => 'bg-[#ECEEEB] text-[#455049] border-[#D1D6CF]'];
@endphp

<span
    {{ $attributes->merge(['class' => 'inline-flex items-center px-2 py-0.5 rounded-[2px] text-[11px] tracking-wide uppercase border whitespace-nowrap ' . $config['class']]) }}
    style="font-weight: 700;"
>
    {{ $config['label'] }}
</span>
