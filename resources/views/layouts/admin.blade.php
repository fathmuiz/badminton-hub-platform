<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Admin & Owner — Lebah Badminton')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-[#F6F5F0] text-[#101D16] antialiased"
      x-data="{
          sidebarOpen: false,
          pendingCount: {{ (int) ($pendingVerificationCount ?? 0) }}
      }"
      @pending-count-updated.window="pendingCount = $event.detail.count">
    @php
        $navItems = [
            ['route' => 'admin.dashboard', 'pattern' => 'admin', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
            ['route' => 'admin.courts', 'pattern' => 'admin/courts*', 'label' => 'Data Lapangan', 'icon' => 'building-2'],
            ['route' => 'admin.schedule', 'pattern' => 'admin/schedule*', 'label' => 'Jadwal', 'icon' => 'calendar'],
            ['route' => 'admin.bookings', 'pattern' => 'admin/bookings*', 'label' => 'Data Booking', 'icon' => 'clipboard-list', 'badge' => true],
            ['route' => 'admin.customers', 'pattern' => 'admin/customers*', 'label' => 'Pelanggan', 'icon' => 'users'],
            ['route' => 'admin.reports', 'pattern' => 'admin/reports*', 'label' => 'Laporan', 'icon' => 'bar-chart-3'],
            ['route' => 'admin.backup', 'pattern' => 'admin/backup*', 'label' => 'Backup Data', 'icon' => 'database'],
            ['route' => 'admin.profile', 'pattern' => 'admin/profile*', 'label' => 'Profil', 'icon' => 'user-circle'],
        ];
        $userName = $currentUser['name'] ?? 'Admin Lebah Badminton';
        $firstName = explode(' ', $userName)[0];
        $initial = strtoupper(substr($userName, 0, 1));
        $roleLabel = ($currentUser['role'] ?? 'admin') === 'owner' ? 'Owner' : 'Admin';
    @endphp

    <div class="flex h-screen bg-[#F6F5F0] overflow-hidden">
        {{-- Desktop Sidebar --}}
        <aside class="hidden lg:flex flex-col w-60 bg-[#0B2B1A] border-r border-[#D9A736]/20 flex-shrink-0 no-print">
            <div class="p-4 border-b border-[#D9A736]/20">
                <a href="{{ route('admin.dashboard') }}">
                    <x-brand-logo variant="dark" :subtitle="'Panel ' . $roleLabel" size="sm" />
                </a>
            </div>
            <nav class="flex-1 p-3 space-y-0.5 overflow-y-auto">
                @foreach($navItems as $item)
                    @php
                        $isActive = $item['pattern'] === 'admin'
                            ? request()->is('admin')
                            : request()->is($item['pattern']);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-[3px] transition-colors text-sm border-l-2 {{ $isActive ? 'bg-[#16472C] text-[#F6EBD0] border-[#D9A736]' : 'text-[#B9C8BF] border-transparent hover:bg-white/5 hover:text-white' }}"
                       style="font-weight: {{ $isActive ? '600' : '400' }};">
                        <div class="flex items-center gap-3">
                            <x-icon :name="$item['icon']" class="w-4 h-4 {{ $isActive ? 'text-[#D9A736]' : '' }}" />
                            <span>{{ $item['label'] }}</span>
                        </div>
                        @if(!empty($item['badge']))
                            <span x-show="pendingCount > 0" x-text="pendingCount"
                                  class="bg-[#D9A736] text-[#0B2B1A] text-xs rounded-[2px] px-1.5 py-0.5 leading-none tabular-nums"
                                  style="font-weight: 800;"></span>
                        @endif
                    </a>
                @endforeach
            </nav>
            <div class="p-3 border-t border-white/10 space-y-1">
                <a href="{{ route('switch.role', 'customer') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-[3px] text-[#E8BC52] hover:bg-white/5 w-full transition-colors text-xs uppercase tracking-wider" style="font-weight: 700;">
                    <x-icon name="arrow-left" class="w-4 h-4" /><span>Mode Pelanggan</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-[3px] text-red-300 hover:bg-red-500/15 w-full transition-colors text-sm">
                        <x-icon name="log-out" class="w-4 h-4" /><span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Mobile Sidebar Drawer --}}
        <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-50 lg:hidden no-print">
            <div class="absolute inset-0 bg-black/60" @click="sidebarOpen = false"></div>
            <aside class="absolute left-0 top-0 bottom-0 w-60 bg-[#0B2B1A] flex flex-col">
                <div class="p-4 border-b border-[#D9A736]/20 flex items-center justify-between">
                    <x-brand-logo variant="dark" :subtitle="'Panel ' . $roleLabel" size="sm" />
                    <button type="button" @click="sidebarOpen = false" class="p-1 text-[#B9C8BF] hover:text-white">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>
                <nav class="flex-1 p-3 space-y-0.5 overflow-y-auto">
                    @foreach($navItems as $item)
                        @php
                            $isActive = $item['pattern'] === 'admin'
                                ? request()->is('admin')
                                : request()->is($item['pattern']);
                        @endphp
                        <a href="{{ route($item['route']) }}"
                           class="flex items-center justify-between px-3 py-2.5 rounded-[3px] transition-colors text-sm border-l-2 {{ $isActive ? 'bg-[#16472C] text-[#F6EBD0] border-[#D9A736]' : 'text-[#B9C8BF] border-transparent hover:bg-white/5 hover:text-white' }}"
                           style="font-weight: {{ $isActive ? '600' : '400' }};">
                            <div class="flex items-center gap-3">
                                <x-icon :name="$item['icon']" class="w-4 h-4 {{ $isActive ? 'text-[#D9A736]' : '' }}" />
                                <span>{{ $item['label'] }}</span>
                            </div>
                            @if(!empty($item['badge']))
                                <span x-show="pendingCount > 0" x-text="pendingCount"
                                      class="bg-[#D9A736] text-[#0B2B1A] text-xs rounded-[2px] px-1.5 py-0.5 leading-none tabular-nums"
                                      style="font-weight: 800;"></span>
                            @endif
                        </a>
                    @endforeach
                </nav>
                <div class="p-3 border-t border-white/10 space-y-1">
                    <a href="{{ route('switch.role', 'customer') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-[3px] text-[#E8BC52] hover:bg-white/5 w-full transition-colors text-xs uppercase tracking-wider" style="font-weight: 700;">
                        <x-icon name="arrow-left" class="w-4 h-4" /><span>Mode Pelanggan</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-[3px] text-red-300 hover:bg-red-500/15 w-full transition-colors text-sm">
                            <x-icon name="log-out" class="w-4 h-4" /><span>Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>
        </div>

        {{-- Main Content Area --}}
        <div class="flex-1 flex flex-col overflow-hidden">
            <header class="bg-white border-b border-[#DCE1DB] h-14 flex items-center justify-between px-5 flex-shrink-0 no-print">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-[3px] hover:bg-[#F6F5F0]">
                        <x-icon name="menu" class="w-5 h-5 text-[#101D16]" />
                    </button>
                    <div class="hidden lg:block">
                        <p class="text-[#526158] text-xs uppercase tracking-wider" style="font-weight: 600;">
                            Panel Administrasi — Hall GOR Badminton Lebah
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden sm:flex items-center border border-[#DCE1DB] rounded-[3px] overflow-hidden text-[11px]">
                        <a href="{{ route('switch.role', 'admin') }}"
                           class="px-2.5 py-1 {{ ($currentUser['role'] ?? 'admin') === 'admin' ? 'bg-[#0B2B1A] text-[#E8BC52]' : 'bg-[#F6F5F0] text-[#526158] hover:text-[#101D16]' }}"
                           style="font-weight: 700;">Admin</a>
                        <a href="{{ route('switch.role', 'owner') }}"
                           class="px-2.5 py-1 {{ ($currentUser['role'] ?? '') === 'owner' ? 'bg-[#0B2B1A] text-[#E8BC52]' : 'bg-[#F6F5F0] text-[#526158] hover:text-[#101D16]' }}"
                           style="font-weight: 700;">Owner</a>
                    </div>
                    <a href="{{ route('admin.bookings') }}" class="p-2 rounded-[3px] hover:bg-[#F6F5F0] relative" title="Verifikasi Pembayaran">
                        <x-icon name="bell" class="w-5 h-5 text-[#526158]" />
                        <span x-show="pendingCount > 0" class="absolute top-1.5 right-1.5 w-2 h-2 bg-[#D9A736] rounded-[1px]"></span>
                    </a>
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 bg-[#0B2B1A] rounded-[3px] flex items-center justify-center text-[#D9A736] text-xs" style="font-weight: 800;">
                            {{ $initial }}
                        </div>
                        <div class="hidden sm:block leading-tight">
                            <span class="text-[#101D16] text-sm block" style="font-weight: 600;">{{ $firstName }}</span>
                            <span class="text-[#526158] text-[10px] uppercase tracking-wider block" style="font-weight: 700;">{{ $roleLabel }}</span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto p-5">
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
