@extends('layouts.app')

@section('title', 'Edit Produk & Resep')
@section('page-title', 'Edit Produk — ' . $product->nama_produk)
@section('page-subtitle', 'Ubah detail produk, status aktif, atau takaran komposisi bahan pemotong stok')

@section('content')
    @php
        $itemsPayload = $inventoryItems->map(fn ($i) => [
            'id' => $i->id,
            'nama' => $i->nama_item,
            'kode' => $i->kode_item,
            'kategori' => $i->kategori,
            'satuan' => $i->satuan,
            'modal' => $i->harga_modal_per_satuan,
        ])->values();

        $existingRows = $product->compositions->map(fn ($c) => [
            'inventory_item_id' => $c->inventory_item_id,
            'jumlah_pakai' => (float) $c->jumlah_pakai,
        ])->values()->all();

        $initialRows = old('compositions', ! empty($existingRows) ? $existingRows : [
            ['inventory_item_id' => $inventoryItems->first()?->id ?? '', 'jumlah_pakai' => 1],
        ]);
    @endphp

    <div
        x-data="productRecipeForm(@js($itemsPayload), @js($initialRows))"
        class="max-w-3xl bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden"
    >
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-sm font-semibold text-slate-900">Perbarui Produk &amp; Bill of Materials (BOM)</h2>
        </div>

        <form method="POST" action="{{ route('products.update', $product) }}" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                <div class="sm:col-span-6">
                    <label for="nama_produk" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Produk / Menu</label>
                    <input
                        id="nama_produk"
                        type="text"
                        name="nama_produk"
                        value="{{ old('nama_produk', $product->nama_produk) }}"
                        required
                        class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                    >
                </div>

                <div class="sm:col-span-3">
                    <label for="kategori" class="block text-sm font-medium text-slate-700 mb-1.5">Kategori</label>
                    <select id="kategori" name="kategori" required class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                        <option value="Paket Sate" @selected(old('kategori', $product->kategori) === 'Paket Sate')>Paket Sate</option>
                        <option value="Satuan" @selected(old('kategori', $product->kategori) === 'Satuan')>Satuan</option>
                        <option value="Pelengkap" @selected(old('kategori', $product->kategori) === 'Pelengkap')>Pelengkap</option>
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label for="harga_jual" class="block text-sm font-medium text-slate-700 mb-1.5">Harga Jual (Rp)</label>
                    <input
                        id="harga_jual"
                        type="number"
                        name="harga_jual"
                        min="0"
                        value="{{ old('harga_jual', $product->harga_jual) }}"
                        x-model.number="hargaJual"
                        required
                        class="block w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-indigo-600 focus:ring-indigo-600"
                    >
                </div>
            </div>

            <div class="flex items-center gap-2">
                <input
                    id="is_active"
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked(old('is_active', $product->is_active))
                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-600"
                >
                <label for="is_active" class="text-sm text-slate-700">Produk aktif dan tersedia pada form transaksi penjualan</label>
            </div>

            <div class="border-t border-slate-200 pt-5 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Komposisi Bahan Pemotong Stok</h3>
                        <p class="text-xs text-slate-500">Takaran bahan yang dipotong per 1 unit penjualan produk ini.</p>
                    </div>
                    <button
                        type="button"
                        @click="addRow()"
                        class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold transition-colors"
                    >
                        + Tambah Bahan
                    </button>
                </div>

                <div class="space-y-2.5">
                    <template x-for="(row, idx) in rows" :key="idx">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <div class="sm:col-span-7">
                                <label :for="'comp-item-' + idx" class="sr-only">Item Bahan</label>
                                <select
                                    :id="'comp-item-' + idx"
                                    :name="`compositions[${idx}][inventory_item_id]`"
                                    x-model="row.inventory_item_id"
                                    required
                                    class="block w-full rounded-lg border-slate-300 bg-white text-sm focus:border-indigo-600 focus:ring-indigo-600"
                                >
                                    <option value="">-- Pilih Bahan Inventori --</option>
                                    <template x-for="inv in items" :key="inv.id">
                                        <option :value="String(inv.id)" x-text="`${inv.nama} (${inv.kode}) [${inv.kategori === 'kemasan' ? 'Kemasan' : 'Resep Sate / ' + inv.kategori.toUpperCase()}] — ${inv.satuan}`"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <label :for="'comp-qty-' + idx" class="sr-only">Jumlah Pakai</label>
                                <div class="relative">
                                    <input
                                        :id="'comp-qty-' + idx"
                                        type="number"
                                        step="0.001"
                                        min="0.001"
                                        :name="`compositions[${idx}][jumlah_pakai]`"
                                        x-model="row.jumlah_pakai"
                                        required
                                        class="block w-full rounded-lg border-slate-300 bg-white text-sm pr-12 tabular-nums focus:border-indigo-600 focus:ring-indigo-600"
                                    >
                                    <span
                                        class="absolute inset-y-0 right-3 flex items-center text-xs text-slate-400 pointer-events-none"
                                        x-text="unitFor(row.inventory_item_id)"
                                    ></span>
                                </div>
                            </div>
                            <div class="sm:col-span-2 flex justify-end">
                                <button
                                    type="button"
                                    @click="removeRow(idx)"
                                    :disabled="rows.length === 1"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 disabled:opacity-40 disabled:cursor-not-allowed"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="rounded-lg bg-slate-900 text-white px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-slate-300">Estimasi HPP Komposisi per Unit:</span>
                    <div class="flex items-center gap-4 tabular-nums">
                        <span class="font-semibold text-white" x-text="'Rp ' + Math.round(estimatedHpp()).toLocaleString('id-ID')"></span>
                        <span class="text-slate-500">|</span>
                        <span :class="estimatedMargin() >= 0 ? 'text-emerald-400 font-semibold' : 'text-rose-400 font-semibold'" x-text="'Est. Margin: Rp ' + Math.round(estimatedMargin()).toLocaleString('id-ID')"></span>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2.5">
                <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
function productRecipeForm(items, initialRows) {
    return {
        items,
        hargaJual: Number(@json(old('harga_jual', $product->harga_jual))),
        rows: initialRows.map((r) => ({
            inventory_item_id: String(r.inventory_item_id || ''),
            jumlah_pakai: r.jumlah_pakai ?? '',
        })),
        addRow() {
            this.rows.push({ inventory_item_id: '', jumlah_pakai: '' });
        },
        removeRow(index) {
            if (this.rows.length > 1) this.rows.splice(index, 1);
        },
        findItem(id) {
            return this.items.find((i) => String(i.id) === String(id));
        },
        unitFor(id) {
            return this.findItem(id)?.satuan || '';
        },
        estimatedHpp() {
            return this.rows.reduce((sum, r) => {
                const item = this.findItem(r.inventory_item_id);
                const qty = parseFloat(r.jumlah_pakai) || 0;
                return sum + (item ? item.modal * qty : 0);
            }, 0);
        },
        estimatedMargin() {
            return (Number(this.hargaJual) || 0) - this.estimatedHpp();
        },
    };
}
</script>
@endpush
