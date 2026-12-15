@props(['expiresAt'])

@php
    $expiresAtWib = $expiresAt->copy()->timezone('Asia/Jakarta');
@endphp

<div
    x-data="{
        expiresAt: @js($expiresAtWib->toIso8601String()),
        remainingSeconds: 0,
        intervalId: null,

        init() {
            this.intervalId = window.setInterval(() => this.updateCountdown(), 1000);
            this.updateCountdown();
        },
        updateCountdown() {
            this.remainingSeconds = Math.max(
                0,
                Math.floor((new Date(this.expiresAt) - new Date()) / 1000)
            );

            if (this.remainingSeconds === 0) {
                window.clearInterval(this.intervalId);
            }
        },
        get formattedTime() {
            const minutes = Math.floor(this.remainingSeconds / 60);
            const seconds = this.remainingSeconds % 60;

            return String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
        },
        destroy() {
            window.clearInterval(this.intervalId);
        }
    }"
    :class="remainingSeconds < 180 ? 'bg-red-50 border-red-300 text-red-900' : 'bg-amber-50 border-amber-300 text-amber-950'"
    {{ $attributes->merge(['class' => 'flex items-start gap-3 border rounded-[3px] p-4 transition-colors']) }}
>
    <x-icon name="clock" class="w-5 h-5 shrink-0 mt-0.5" />
    <div>
        <p class="text-sm" style="font-weight: 700;">Batas bayar pukul {{ $expiresAtWib->format('H:i') }} WIB</p>
        <p class="mt-1 text-lg font-mono tabular-nums" style="font-weight: 800;" role="timer" aria-live="off">
            Sisa waktu: <span x-text="formattedTime"></span>
        </p>
        <p x-show="remainingSeconds === 0" x-cloak class="mt-1 text-sm" style="font-weight: 700;" role="status" aria-live="polite">
            Waktu habis, memperbarui status...
        </p>
    </div>
</div>
