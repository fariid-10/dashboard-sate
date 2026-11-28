@extends('layouts.app')

@section('title', 'Catat Transaksi Penjualan')
@section('page-title', 'Input Transaksi Penjualan Baru')
@section('page-subtitle', 'Validasi stok komponen bahan secara real-time & potong inventori otomatis dalam transaksi atomik')

@section('content')
    @php
        $productsPayload = $products->map(fn ($p) => [
            'id' => $p->id,
            'nama' => $p->nama_produk,
            'kategori' => $p->kategori,
            'harga' => $p->harga_jual,
            'compositions' => $p->compositions->map(fn ($c) => [
                'inventory_item_id' => $c->inventory_item_id,
                'nama_item' => $c->inventoryItem?->nama_item,
                'satuan' => $c->inventoryItem?->satuan,
                'stok_tersedia' => (float) ($c->inventoryItem?->stok_tersedia ?? 0),
                'jumlah_pakai' => (float) $c->jumlah_pakai,
            ])->values(),
        ])->values();

        $initialItems = old('items', [
            ['product_id' => $products->first()?->id ?? '', 'qty_terjual' => 1],
        ]);
    @endphp

    <form
        method="POST"
        action="{{ route('sales.store') }}"
        x-data="saleTransactionForm(@js($productsPayload), @js($initialItems))"
        class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start"
    >
        @csrf

        {{-- Left Column: Sale Header & Line Items --}}
        <div class="xl:col-span-8 space-y-6">
            <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200">
                    <h2 class="text-sm font-semibold text-slate-900">Informasi Transaksi</h2>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="tanggal_transaksi" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Transaksi</label>
                        <input
                            id="tanggal_transaksi"
                            type="date"
                            name="tanggal_transaksi"
                            value="{{ old('tanggal_transaksi', now()->toDateString()) }}"
                            required
                            class="block w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-indigo-600 focus:ring-indigo-600"
                        >
                    </div>
                    <div>
                        <label for="metode_pembayaran" class="block text-sm font-medium text-slate-700 mb-1.5">Metode Pembayaran</label>
                        <select
                            id="metode_pembayaran"
                            name="metode_pembayaran"
                            required
                            class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                        >
                            <option value="Tunai" @selected(old('metode_pembayaran') === 'Tunai')>Tunai</option>
                            <option value="QRIS" @selected(old('metode_pembayaran') === 'QRIS')>QRIS</option>
                            <option value="Transfer" @selected(old('metode_pembayaran') === 'Transfer')>Transfer</option>
                        </select>
                    </div>
                    <div>
                        <label for="catatan" class="block text-sm font-medium text-slate-700 mb-1.5">Catatan (Opsional)</label>
                        <input
                            id="catatan"
                            type="text"
                            name="catatan"
                            value="{{ old('catatan') }}"
                            placeholder="Contoh: Pesanan besek acara"
                            class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                        >
                    </div>
                </div>
            </div>

            {{-- Dynamic Product Lines --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Item Produk Terjual</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Tambahkan satu atau beberapa produk dalam satu invoice</p>
                    </div>
                    <button
                        type="button"
                        @click="addRow()"
                        class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold transition-colors"
                    >
                        + Tambah Produk
                    </button>
                </div>

                <div class="p-6 space-y-3">
                    <template x-for="(row, idx) in rows" :key="idx">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="sm:col-span-6">
                                <label :for="'sale-product-' + idx" class="block text-[11px] font-medium text-slate-500 mb-1">Produk</label>
                                <select
                                    :id="'sale-product-' + idx"
                                    :name="`items[${idx}][product_id]`"
                                    x-model="row.product_id"
                                    required
                                    class="block w-full rounded-lg border-slate-300 bg-white text-sm focus:border-indigo-600 focus:ring-indigo-600"
                                >
                                    <option value="">-- Pilih Produk --</option>
                                    <template x-for="prod in products" :key="prod.id">
                                        <option :value="String(prod.id)" x-text="`${prod.nama} — Rp ${prod.harga.toLocaleString('id-ID')}`"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label :for="'sale-qty-' + idx" class="block text-[11px] font-medium text-slate-500 mb-1">Qty</label>
                                <input
                                    :id="'sale-qty-' + idx"
                                    type="number"
                                    min="1"
                                    step="1"
                                    :name="`items[${idx}][qty_terjual]`"
                                    x-model.number="row.qty_terjual"
                                    required
                                    class="block w-full rounded-lg border-slate-300 bg-white text-sm tabular-nums focus:border-indigo-600 focus:ring-indigo-600"
                                >
                            </div>
                            <div class="sm:col-span-3 text-left sm:text-right">
                                <div class="text-[11px] font-medium text-slate-500 mb-1">Subtotal</div>
                                <div class="text-sm font-semibold text-slate-900 tabular-nums" x-text="formatRupiah(rowSubtotal(row))"></div>
                            </div>
                            <div class="sm:col-span-1 flex justify-end">
                                <button
                                    type="button"
                                    @click="removeRow(idx)"
                                    :disabled="rows.length === 1"
                                    aria-label="Hapus baris"
                                    class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 disabled:opacity-30 disabled:cursor-not-allowed"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Right Column: Grand Total & Real-Time Stock Deduction Preview --}}
        <div class="xl:col-span-4 space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200">
                    <h2 class="text-sm font-semibold text-slate-900">Ringkasan Pembayaran</h2>
                </div>
                <div class="p-5 space-y-4">
                    <div class="flex items-baseline justify-between">
                        <span class="text-sm text-slate-600">Total Pemasukan</span>
                        <span class="text-2xl font-bold text-emerald-600 tabular-nums" x-text="formatRupiah(grandTotal())"></span>
                    </div>

                    <div class="border-t border-slate-200 pt-4 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Estimasi Pemotongan Stok</h3>
                            <span
                                x-show="hasShortage()"
                                class="text-[11px] font-semibold text-rose-600"
                            >
                                Stok tidak cukup
                            </span>
                        </div>

                        <div class="space-y-2">
                            <template x-for="impact in stockImpact()" :key="impact.inventory_item_id">
                                <div
                                    class="flex items-center justify-between text-xs p-2.5 rounded-lg border"
                                    :class="impact.shortage ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-slate-50 border-slate-200 text-slate-700'"
                                >
                                    <div class="min-w-0 pr-2">
                                        <div class="font-medium truncate" x-text="impact.nama_item"></div>
                                        <div class="text-[11px] opacity-75 tabular-nums" x-text="`Tersedia: ${formatQty(impact.stok_tersedia, impact.satuan)} ${impact.satuan}`"></div>
                                    </div>
                                    <div class="text-right tabular-nums shrink-0">
                                        <div class="font-semibold" :class="impact.shortage ? 'text-rose-700' : 'text-slate-900'" x-text="`-${formatQty(impact.needed, impact.satuan)} ${impact.satuan}`"></div>
                                        <div class="text-[11px]" x-text="impact.shortage ? 'Kurang!' : `Sisa: ${formatQty(impact.stok_tersedia - impact.needed, impact.satuan)}`"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-2 space-y-2">
                        <button
                            type="submit"
                            :disabled="hasShortage()"
                            class="w-full px-4 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-semibold shadow-xs transition-colors"
                        >
                            Simpan Transaksi &amp; Potong Stok
                        </button>
                        <a
                            href="{{ route('sales.index') }}"
                            class="block w-full text-center px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium"
                        >
                            Batal
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
function saleTransactionForm(products, initialRows) {
    return {
        products,
        rows: initialRows.map((r) => ({
            product_id: String(r.product_id || ''),
            qty_terjual: Number(r.qty_terjual || 1),
        })),
        addRow() {
            this.rows.push({ product_id: '', qty_terjual: 1 });
        },
        removeRow(idx) {
            if (this.rows.length > 1) this.rows.splice(idx, 1);
        },
        findProduct(id) {
            return this.products.find((p) => String(p.id) === String(id));
        },
        rowSubtotal(row) {
            const p = this.findProduct(row.product_id);
            const qty = Math.max(0, Number(row.qty_terjual) || 0);
            return p ? p.harga * qty : 0;
        },
        grandTotal() {
            return this.rows.reduce((sum, r) => sum + this.rowSubtotal(r), 0);
        },
        stockImpact() {
            const map = {};
            this.rows.forEach((row) => {
                const prod = this.findProduct(row.product_id);
                const qty = Math.max(0, Number(row.qty_terjual) || 0);
                if (!prod || qty <= 0) return;

                prod.compositions.forEach((comp) => {
                    const key = comp.inventory_item_id;
                    if (!map[key]) {
                        map[key] = {
                            inventory_item_id: key,
                            nama_item: comp.nama_item,
                            satuan: comp.satuan,
                            stok_tersedia: comp.stok_tersedia,
                            needed: 0,
                        };
                    }
                    map[key].needed = Math.round((map[key].needed + comp.jumlah_pakai * qty) * 1000) / 1000;
                });
            });

            return Object.values(map).map((item) => ({
                ...item,
                shortage: item.needed > item.stok_tersedia,
            }));
        },
        hasShortage() {
            return this.stockImpact().some((i) => i.shortage);
        },
        formatRupiah(val) {
            return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
        },
        formatQty(val, satuan) {
            const num = Number(val || 0);
            if (satuan === 'kg') {
                return num.toLocaleString('id-ID', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
            }
            return Number.isInteger(num)
                ? num.toLocaleString('id-ID')
                : num.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
        },
    };
}
</script>
@endpush
