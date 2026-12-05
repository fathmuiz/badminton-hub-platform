@extends('layouts.admin')

@section('title', 'Data Pelanggan — Panel Admin Lebah Badminton')

@section('content')
@php
    $customersWithStats = collect($customers)->map(function ($c) use ($bookings) {
        $c['totalBookings'] = collect($bookings)->where('customerId', $c['id'])->count();
        return $c;
    })->values()->all();
    $activeCustomerCount = collect($customersWithStats)->where('totalBookings', '>', 0)->count();
    $totalValidBookings = collect($bookings)->where('status', '!=', 'dibatalkan')->count();
@endphp

<div x-data="{
        search: '',
        customers: @js($customersWithStats),
        filtered() {
            const q = this.search.toLowerCase();
            return this.customers.filter(c =>
                !q || c.name.toLowerCase().includes(q) || c.email.toLowerCase().includes(q) || c.phone.includes(q)
            );
        },
        formatJoinDate(dateStr) {
            return new Date(dateStr + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        }
    }">
    <div class="mb-6">
        <h1 style="font-weight: 800; font-size: 1.65rem;" class="text-[#101D16] tracking-tight">Data Pelanggan</h1>
        <p class="text-[#526158] text-sm">Daftar seluruh pelanggan terdaftar di Hall GOR Badminton Lebah.</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 bg-white border border-[#DCE1DB] rounded-[3px] divide-x divide-y md:divide-y-0 divide-[#DCE1DB] mb-6">
        @foreach([
            ['label' => 'Total Pelanggan', 'value' => count($customersWithStats), 'color' => '#0B2B1A'],
            ['label' => 'Pelanggan Aktif', 'value' => $activeCustomerCount, 'color' => '#114A2B'],
            ['label' => 'Total Booking', 'value' => $totalValidBookings, 'color' => '#9A6E12'],
        ] as $s)
            <div class="p-5">
                <p class="tabular-nums" style="font-weight: 800; font-size: 1.75rem; color: {{ $s['color'] }};">{{ $s['value'] }}</p>
                <p class="text-[#526158] text-xs uppercase tracking-wider mt-1" style="font-weight: 600;">{{ $s['label'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="relative mb-4">
        <x-icon name="search" class="absolute left-3 top-2.5 w-4 h-4 text-[#526158]" />
        <input type="text" x-model="search" placeholder="Cari nama, email, atau telepon..."
               class="w-full pl-9 pr-4 py-2.5 bg-white border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] text-sm" />
    </div>

    <div class="bg-white border border-[#DCE1DB] rounded-[3px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#F6F5F0] border-b border-[#DCE1DB]">
                    <tr>
                        @foreach(['Pelanggan', 'Email', 'Telepon', 'Jumlah Booking', 'Bergabung'] as $h)
                            <th class="px-5 py-3 text-left text-[#526158] text-[11px] uppercase tracking-wider" style="font-weight: 700;">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(c, i) in filtered()" :key="c.id">
                        <tr :class="i % 2 === 0 ? 'bg-white' : 'bg-[#FAFAF8]'" class="border-b border-[#ECEEEB] hover:bg-[#F2F6F3] transition-colors">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 bg-[#0B2B1A] rounded-[2px] flex items-center justify-center text-[#E8BC52] text-xs flex-shrink-0" style="font-weight: 800;"
                                         x-text="c.name.charAt(0)"></div>
                                    <span style="font-weight: 700;" class="text-[#101D16] text-sm" x-text="c.name"></span>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-sm text-[#526158]" x-text="c.email"></td>
                            <td class="px-5 py-3 text-sm text-[#526158] tabular-nums" x-text="c.phone"></td>
                            <td class="px-5 py-3">
                                <span class="text-[#0B2B1A] tabular-nums" style="font-weight: 800;" x-text="c.totalBookings"></span>
                            </td>
                            <td class="px-5 py-3 text-sm text-[#526158]" x-text="formatJoinDate(c.joinedAt)"></td>
                        </tr>
                    </template>
                    <tr x-show="filtered().length === 0" x-cloak>
                        <td colspan="5" class="px-5 py-10 text-center text-[#526158] text-sm">Tidak ada pelanggan ditemukan</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
