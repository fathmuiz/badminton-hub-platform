<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Pelanggan — Lebah Badminton')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-[#F6F5F0] text-[#101D16] antialiased min-h-screen" x-data="{ menuOpen: false, dropdownOpen: false }">
    @php
        $navLinks = [
            ['route' => 'customer.dashboard', 'pattern' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
            ['route' => 'customer.booking', 'pattern' => 'booking*', 'label' => 'Booking', 'icon' => 'calendar'],
            ['route' => 'customer.history', 'pattern' => 'history*', 'label' => 'Riwayat', 'icon' => 'history'],
        ];
        $userName = $currentUser['name'] ?? 'Andi Pratama';
        $firstName = explode(' ', $userName)[0];
        $initial = strtoupper(substr($userName, 0, 1));
    @endphp

    <nav class="bg-[#0B2B1A] border-b border-[#D9A736]/25 sticky top-0 z-50 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <a href="{{ route('customer.dashboard') }}" class="flex items-center">
                    <x-brand-logo variant="dark" size="sm" />
                </a>

                <div class="hidden md:flex items-center gap-1">
                    @foreach($navLinks as $link)
                        @php $active = request()->is($link['pattern']); @endphp
                        <a href="{{ route($link['route']) }}"
                           class="px-4 py-2 rounded-[3px] transition-colors flex items-center gap-2 text-sm {{ $active ? 'bg-[#D9A736] text-[#0B2B1A]' : 'text-[#DCE5DF] hover:bg-white/10 hover:text-white' }}"
                           style="font-weight: {{ $active ? '700' : '500' }};">
                            <x-icon :name="$link['icon']" class="w-4 h-4" />
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </div>

                <div class="hidden md:flex items-center gap-3">
                    @if(($currentUser['role'] ?? '') === 'admin')
                        <a href="{{ route('admin.dashboard') }}"
                           class="text-[11px] uppercase tracking-wider px-2.5 py-1 rounded-[2px] border border-[#D9A736]/40 text-[#E8BC52] hover:bg-[#D9A736]/15 transition-colors"
                           style="font-weight: 700;" title="Kembali ke Panel Admin">
                            Panel Admin →
                        </a>
                    @endif
                    <div class="relative" @click.outside="dropdownOpen = false">
                        <button type="button" @click="dropdownOpen = !dropdownOpen"
                                class="flex items-center gap-2.5 px-3 py-1.5 rounded-[3px] border border-white/15 hover:border-[#D9A736]/60 transition-colors">
                            <div class="w-7 h-7 bg-[#D9A736] rounded-[2px] flex items-center justify-center text-[#0B2B1A] text-xs" style="font-weight: 800;">
                                {{ $initial }}
                            </div>
                            <span class="text-[#F6EBD0] text-sm" style="font-weight: 500;">{{ $firstName }}</span>
                        </button>

                        <div x-show="dropdownOpen" x-cloak x-transition
                             class="absolute right-0 mt-1.5 w-48 bg-white rounded-[3px] shadow-md border border-[#DCE1DB] py-1 z-50">
                            <a href="{{ route('customer.profile') }}" class="flex items-center gap-2 px-4 py-2 text-[#101D16] hover:bg-[#F6F5F0] text-sm">
                                <x-icon name="user" class="w-4 h-4" />Profil Saya
                            </a>
                            <a href="{{ route('landing') }}" class="flex items-center gap-2 px-4 py-2 text-[#526158] hover:bg-[#F6F5F0] text-sm">
                                <x-icon name="arrow-left" class="w-4 h-4" />Beranda Publik
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex items-center gap-2 px-4 py-2 text-[#A82828] hover:bg-[#FDECEC] w-full text-sm text-left">
                                    <x-icon name="log-out" class="w-4 h-4" />Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <button type="button" @click="menuOpen = !menuOpen" class="md:hidden p-2 rounded-[3px] text-[#F6EBD0] hover:bg-white/10">
                    <template x-if="!menuOpen"><x-icon name="menu" class="w-5 h-5" /></template>
                    <template x-if="menuOpen"><x-icon name="x" class="w-5 h-5" /></template>
                </button>
            </div>
        </div>

        <div x-show="menuOpen" x-cloak class="md:hidden border-t border-white/10 py-2 px-4 bg-[#0B2B1A]">
            @foreach($navLinks as $link)
                @php $active = request()->is($link['pattern']); @endphp
                <a href="{{ route($link['route']) }}"
                   class="flex items-center gap-2 px-3 py-2 rounded-[3px] mb-1 text-sm {{ $active ? 'bg-[#D9A736] text-[#0B2B1A]' : 'text-[#DCE5DF] hover:bg-white/10' }}"
                   style="font-weight: {{ $active ? '700' : '500' }};">
                    <x-icon :name="$link['icon']" class="w-4 h-4" />{{ $link['label'] }}
                </a>
            @endforeach
            <hr class="my-2 border-white/10" />
            <a href="{{ route('customer.profile') }}" class="flex items-center gap-2 px-3 py-2 text-[#DCE5DF] hover:bg-white/10 rounded-[3px] text-sm">
                <x-icon name="user" class="w-4 h-4" />Profil Saya
            </a>
            @if(($currentUser['role'] ?? '') === 'admin')
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-3 py-2 text-[#E8BC52] hover:bg-white/10 rounded-[3px] text-sm">
                    <x-icon name="shield" class="w-4 h-4" />Panel Admin
                </a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex items-center gap-2 px-3 py-2 text-red-300 hover:bg-red-500/20 rounded-[3px] w-full text-sm text-left">
                    <x-icon name="log-out" class="w-4 h-4" />Keluar
                </button>
            </form>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
