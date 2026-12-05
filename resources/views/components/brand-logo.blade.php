@props([
    'variant' => 'light',
    'subtitle' => null,
    'size' => 'md',
])

@php
    $imgSize = $size === 'sm' ? 'w-9 h-9' : 'w-10 h-10';
    $titleColor = $variant === 'dark' ? 'text-[#F6EBD0]' : 'text-[#0B2B1A]';
    $subColor = $variant === 'dark' ? 'text-[#D9A736]' : 'text-[#526158]';
    $fontSize = $size === 'sm' ? '0.9rem' : '1rem';
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-2.5']) }}>
    <img
        src="{{ asset('images/lebah-badminton-logo.jpg') }}"
        alt="Logo Lebah Badminton"
        class="{{ $imgSize }} object-cover rounded-[3px] border border-[#D9A736]/50 flex-shrink-0 bg-[#0B2B1A]"
    />
    <div class="leading-none">
        <div class="{{ $titleColor }} tracking-tight uppercase" style="font-weight: 800; font-size: {{ $fontSize }};">
            Lebah Badminton
        </div>
        @if($subtitle)
            <div class="{{ $subColor }} text-[11px] mt-1 tracking-wide uppercase" style="font-weight: 600;">
                {{ $subtitle }}
            </div>
        @endif
    </div>
</div>
