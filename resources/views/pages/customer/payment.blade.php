@extends('layouts.customer')

@section('title', 'Pembayaran QRIS — Hall GOR Badminton Lebah')

@section('content')
@php
    $holdIsActive = ($booking['holdExpiresAtCarbon'] ?? null)
        && $booking['holdExpiresAtCarbon']->isFuture();
    $canPay = !empty($booking['snapToken']) && $holdIsActive;
@endphp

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
            @if(($booking['paymentStatus'] ?? '') === 'lunas')
                <x-icon name="check-circle" class="w-14 h-14 text-[#114A2B] mx-auto mb-4" />
                <h2 style="font-weight: 700;" class="text-[#101D16]">Pembayaran Lunas</h2>
            @else
                <x-icon name="x-circle" class="w-14 h-14 text-[#A82828] mx-auto mb-4" />
                <h2 style="font-weight: 700;" class="text-[#101D16]">Pembayaran Sudah Diproses</h2>
            @endif
            <p class="text-[#526158] mt-2 text-sm">Status booking: {{ str_replace('_', ' ', $booking['status']) }}</p>
            <a href="{{ route('customer.history.detail', $booking['id']) }}" class="text-[#113D25] mt-4 inline-block hover:underline text-sm" style="font-weight: 600;">Lihat Detail Booking</a>
        </div>
    @else
        <h1 class="text-[#101D16] mb-1.5 tracking-tight" style="font-weight: 800; font-size: 1.75rem;">Pembayaran Booking</h1>
        <p class="text-[#526158] mb-6 text-sm">Bayar lunas 100% melalui Midtrans Snap. Pilih metode pembayaran yang tersedia pada jendela pembayaran.</p>

        @if($booking['holdExpiresAtCarbon'] ?? null)
            <x-payment-countdown :expires-at="$booking['holdExpiresAtCarbon']" class="mb-6" />
        @endif

        <section class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 mb-5">
            <h2 class="text-[#101D16] mb-4 text-xs uppercase tracking-wider" style="font-weight: 800;">Detail Booking</h2>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-[#526158]">Kode Booking</dt><dd class="font-mono text-[#101D16]" style="font-weight: 700;">{{ $booking['code'] }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-[#526158]">Lapangan</dt><dd class="text-right text-[#101D16]" style="font-weight: 600;">{{ $booking['courtName'] }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-[#526158]">Tanggal</dt><dd class="text-right text-[#101D16]" style="font-weight: 600;">{{ \App\Services\GorService::formatDateIndo($booking['date']) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-[#526158]">Jam Main</dt><dd class="text-right text-[#101D16] tabular-nums" style="font-weight: 600;">{{ \App\Services\GorService::formatTime($booking['startHour']) }}–{{ \App\Services\GorService::formatTime($booking['endHour']) }} WIB</dd></div>
                <div class="flex justify-between items-baseline gap-4 border-t border-[#ECEEEB] pt-3"><dt class="text-[#101D16]" style="font-weight: 700;">Total Lunas 100%</dt><dd class="text-right text-[#0B2B1A] tabular-nums text-lg" style="font-weight: 800;">{{ \App\Services\GorService::formatCurrency($booking['totalPrice']) }}</dd></div>
            </dl>
        </section>

        @if($canPay)
            <button
                id="pay-button"
                type="button"
                class="w-full bg-[#0B2B1A] text-[#F6EBD0] py-3.5 rounded-[3px] hover:bg-[#14452B] transition-colors text-sm uppercase tracking-wide"
                style="font-weight: 700;"
            >
                Bayar Sekarang
            </button>
        @endif

        @if($holdIsActive)
            <button
                id="change-payment-method-button"
                type="button"
                class="w-full mt-3 bg-white border border-[#0B2B1A] text-[#0B2B1A] py-3 rounded-[3px] hover:bg-[#F3F6F2] transition-colors text-sm uppercase tracking-wide disabled:opacity-60 disabled:cursor-wait"
                style="font-weight: 700;"
            >
                Ubah Metode Pembayaran
            </button>
            <p id="payment-regeneration-error" class="hidden mt-3 text-sm text-[#A82828]" role="alert"></p>
        @elseif(($booking['holdExpiresAtCarbon'] ?? null) && $booking['holdExpiresAtCarbon']->lte(now('Asia/Jakarta')))
            <div class="bg-[#FEF6E0] border border-[#E8C872] rounded-[3px] p-4 text-[#7A5912] text-sm" role="status">
                Batas pembayaran telah lewat. Sistem sedang menyelaraskan status transaksi Midtrans; booking otomatis dibatalkan setelah masa toleransi {{ \App\Models\Booking::PAYMENT_HOLD_GRACE_MINUTES }} menit.
            </div>
        @else
            <div class="bg-[#FDECEC] border border-[#F2BCBC] rounded-[3px] p-4 text-[#A82828] text-sm" role="alert">
                Token pembayaran tidak tersedia. Silakan hubungi administrator.
            </div>
        @endif
    @endif
</div>

@if($booking && $booking['status'] === 'menunggu_pembayaran')
    <script src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const payButton = document.getElementById('pay-button');
            const changePaymentMethodButton = document.getElementById('change-payment-method-button');
            const regenerationError = document.getElementById('payment-regeneration-error');
            let currentSnapToken = @js($booking['snapToken']);
            const snapOptions = {
                onSuccess: () => window.location.reload(),
                onPending: () => window.location.reload(),
                onError: () => window.location.reload(),
                onClose: () => {},
            };
            const openSnap = (token) => {
                if (!window.snap || !token) {
                    throw new Error('Jendela pembayaran belum siap. Silakan coba kembali.');
                }

                window.snap.pay(token, snapOptions);
            };

            if (payButton) {
                payButton.addEventListener('click', () => {
                    try {
                        openSnap(currentSnapToken);
                    } catch (error) {
                        if (regenerationError) {
                            regenerationError.textContent = error.message;
                            regenerationError.classList.remove('hidden');
                        }
                    }
                });
            }

            if (changePaymentMethodButton) {
                changePaymentMethodButton.addEventListener('click', async () => {
                    const originalLabel = changePaymentMethodButton.textContent;
                    changePaymentMethodButton.disabled = true;
                    changePaymentMethodButton.textContent = 'Menyiapkan pembayaran...';

                    if (regenerationError) {
                        regenerationError.textContent = '';
                        regenerationError.classList.add('hidden');
                    }

                    try {
                        const response = await fetch(@js(route('customer.payment.regenerate', ['bookingId' => $booking['id']])), {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': @js(csrf_token()),
                            },
                            credentials: 'same-origin',
                        });
                        const result = await response.json();

                        if (!response.ok) {
                            throw new Error(result.errors?.payment?.[0] || result.message || 'Metode pembayaran tidak dapat diperbarui.');
                        }

                        currentSnapToken = result.snapToken;
                        openSnap(currentSnapToken);
                    } catch (error) {
                        if (regenerationError) {
                            regenerationError.textContent = error.message || 'Metode pembayaran tidak dapat diperbarui.';
                            regenerationError.classList.remove('hidden');
                        }
                    } finally {
                        changePaymentMethodButton.disabled = false;
                        changePaymentMethodButton.textContent = originalLabel;
                    }
                });
            }

            const statusUrl = @js(route('customer.history.status', ['bookingId' => $booking['id']]));
            const pollId = window.setInterval(async () => {
                try {
                    const response = await fetch(statusUrl, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) return;

                    const status = await response.json();
                    if (status.payment_status === 'lunas' || status.status !== 'menunggu_pembayaran') {
                        window.clearInterval(pollId);
                        window.location.reload();
                    }
                } catch (error) {
                    // Abaikan gangguan jaringan sementara saat polling status.
                }
            }, 5000);
        });
    </script>
@endif
@endsection
