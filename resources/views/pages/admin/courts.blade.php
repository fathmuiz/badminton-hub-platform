@extends('layouts.admin')

@section('title', 'Data Lapangan — Panel Admin Lebah Badminton')

@section('content')
<div x-data="adminCourtsManager(@js($courts))">
    <div class="flex items-center justify-between mb-6 gap-4">
        <div>
            <h1 style="font-weight: 800; font-size: 1.65rem;" class="text-[#101D16] tracking-tight">Data Lapangan</h1>
            <p class="text-[#526158] text-sm">Kelola lapangan badminton Hall GOR Badminton Lebah.</p>
        </div>
        <button type="button" @click="openAdd()"
                class="flex items-center gap-2 bg-[#0B2B1A] text-[#F6EBD0] px-4 py-2.5 rounded-[3px] hover:bg-[#14452B] transition-colors text-xs uppercase tracking-wider"
                style="font-weight: 700;">
            <x-icon name="plus" class="w-4 h-4 text-[#E8BC52]" />Tambah Lapangan
        </button>
    </div>

    <div class="bg-white border border-[#DCE1DB] rounded-[3px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#F6F5F0] border-b border-[#DCE1DB]">
                    <tr>
                        @foreach(['Lapangan', 'Harga/Jam', 'Status', 'Aksi'] as $h)
                            <th class="px-5 py-3 text-left text-[#526158] text-[11px] uppercase tracking-wider" style="font-weight: 700;">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(c, i) in courts" :key="c.id">
                        <tr :class="i % 2 === 0 ? 'bg-white' : 'bg-[#FAFAF8]'" class="border-b border-[#ECEEEB]">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <img :src="c.image" :alt="c.name" class="w-14 h-10 rounded-[2px] border border-[#DCE1DB] object-cover flex-shrink-0" />
                                    <div>
                                        <p style="font-weight: 700;" class="text-[#101D16] text-sm" x-text="c.name"></p>
                                        <p class="text-[#526158] text-xs" x-text="c.description.length > 65 ? c.description.substring(0, 65) + '...' : c.description"></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-sm text-[#0B2B1A] tabular-nums" style="font-weight: 700;" x-text="window.formatRupiah(c.pricePerHour)"></td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="c.isActive = !c.isActive"
                                            :class="c.isActive ? 'bg-[#113D25]' : 'bg-[#CBD2C9]'"
                                            class="relative inline-flex h-5 w-10 items-center rounded-[2px] transition-colors">
                                        <span :class="c.isActive ? 'translate-x-5' : 'translate-x-0.5'"
                                              class="inline-block h-3.5 w-3.5 transform rounded-[1px] bg-white transition-transform"></span>
                                    </button>
                                    <span :class="c.isActive ? 'text-[#114A2B]' : 'text-[#8A988F]'"
                                          class="text-xs uppercase tracking-wider" style="font-weight: 700;"
                                          x-text="c.isActive ? 'Aktif' : 'Nonaktif'"></span>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="openEdit(c)"
                                            class="p-1.5 text-[#526158] hover:text-[#0B2B1A] hover:bg-[#EEF1EC] rounded-[2px] transition-colors">
                                        <x-icon name="edit-2" class="w-4 h-4" />
                                    </button>
                                    <button type="button" @click="deleteConfirm = c.id"
                                            class="p-1.5 text-[#526158] hover:text-[#A82828] hover:bg-[#FDECEC] rounded-[2px] transition-colors">
                                        <x-icon name="trash-2" class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah / Edit Lapangan --}}
    <div x-show="showModal" x-cloak class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 w-full max-w-md" @click.outside="showModal = false">
            <div class="flex items-center justify-between mb-5 pb-3 border-b border-[#ECEEEB]">
                <h2 style="font-weight: 800;" class="text-[#101D16]" x-text="editingId ? 'Edit Lapangan' : 'Tambah Lapangan'"></h2>
                <button type="button" @click="showModal = false" class="p-1.5 hover:bg-[#F6F5F0] rounded-[2px]">
                    <x-icon name="x" class="w-5 h-5 text-[#526158]" />
                </button>
            </div>
            <form @submit.prevent="saveCourt()" class="space-y-4">
                <div>
                    <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Nama Lapangan</label>
                    <input type="text" x-model="form.name" required placeholder="Contoh: Lapangan D"
                           class="w-full px-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white text-sm" />
                </div>
                <div>
                    <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Harga per Jam (Rp)</label>
                    <input type="number" x-model.number="form.pricePerHour" required min="10000" step="5000"
                           class="w-full px-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white text-sm tabular-nums" />
                </div>
                <div>
                    <label class="block text-[#101D16] mb-1.5 text-sm" style="font-weight: 600;">Deskripsi</label>
                    <textarea x-model="form.description" rows="3" placeholder="Karpet vinyl standar kompetisi..."
                              class="w-full px-3.5 py-2.5 bg-[#FAFAF8] border border-[#CFD6CE] rounded-[3px] focus:outline-none focus:border-[#113D25] focus:bg-white resize-none text-sm"></textarea>
                </div>
                <div class="flex gap-2.5 pt-2">
                    <button type="button" @click="showModal = false"
                            class="flex-1 py-2.5 border border-[#CFD6CE] text-[#101D16] rounded-[3px] hover:bg-[#F6F5F0] text-sm" style="font-weight: 600;">
                        Batal
                    </button>
                    <button type="submit"
                            class="flex-1 py-2.5 bg-[#0B2B1A] text-[#F6EBD0] rounded-[3px] hover:bg-[#14452B] text-sm" style="font-weight: 700;"
                            x-text="editingId ? 'Simpan' : 'Tambah'"></button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus --}}
    <div x-show="deleteConfirm !== null" x-cloak class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
        <div class="bg-white border border-[#DCE1DB] rounded-[3px] p-6 max-w-sm w-full" @click.outside="deleteConfirm = null">
            <h3 style="font-weight: 700;" class="text-[#101D16] text-center mb-2">Hapus Lapangan?</h3>
            <p class="text-[#526158] text-sm text-center mb-5">Data lapangan ini akan dihapus dari daftar (simulasi frontend).</p>
            <div class="flex gap-2.5">
                <button type="button" @click="deleteConfirm = null" class="flex-1 py-2.5 border border-[#CFD6CE] rounded-[3px] text-[#101D16] text-sm" style="font-weight: 600;">Batal</button>
                <button type="button" @click="confirmDelete()" class="flex-1 py-2.5 bg-[#A82828] text-white rounded-[3px] hover:bg-[#8E2020] text-sm" style="font-weight: 700;">Hapus</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function adminCourtsManager(initialCourts) {
    return {
        courts: initialCourts,
        showModal: false,
        editingId: null,
        deleteConfirm: null,
        form: { name: '', pricePerHour: 80000, description: '', image: '/images/WhatsApp_Image_2026-12-03_at_16.44.39.jpeg' },

        openAdd() {
            this.editingId = null;
            this.form = { name: '', pricePerHour: 80000, description: '', image: '/images/WhatsApp_Image_2026-12-03_at_16.44.39.jpeg' };
            this.showModal = true;
        },

        openEdit(court) {
            this.editingId = court.id;
            this.form = { name: court.name, pricePerHour: court.pricePerHour, description: court.description, image: court.image };
            this.showModal = true;
        },

        saveCourt() {
            if (this.editingId) {
                const idx = this.courts.findIndex(c => c.id === this.editingId);
                if (idx !== -1) {
                    this.courts[idx] = { ...this.courts[idx], ...this.form };
                }
            } else {
                this.courts.push({
                    id: 'court-' + Date.now(),
                    ...this.form,
                    isActive: true
                });
            }
            this.showModal = false;
        },

        confirmDelete() {
            this.courts = this.courts.filter(c => c.id !== this.deleteConfirm);
            this.deleteConfirm = null;
        }
    };
}
</script>
@endpush
