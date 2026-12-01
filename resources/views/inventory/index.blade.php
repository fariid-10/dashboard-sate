@extends('layouts.app')

@section('title', 'Stok Bahan & Tusukan')
@section('page-title', 'Stok Bahan & Tusukan')
@section('page-subtitle', 'Kelola persediaan fisik tusukan, bumbu, kemasan, serta input produksi dapur harian')

@section('header-actions')
    <a
        href="{{ route('stock-logs.index') }}"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-medium transition-colors"
    >
        Riwayat Mutasi
    </a>
    <a
        href="{{ route('inventory.create') }}"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-medium shadow-xs transition-colors"
    >
        + Item Baru
    </a>
@endsection

@section('content')
    {{-- Summary Strip --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Jenis Bahan</div>
            <div class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">{{ $summary['total_items'] }}</div>
        </div>
        <div class="bg-white border {{ $summary['low_stock_count'] > 0 ? 'border-rose-200' : 'border-slate-200' }} rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Peringatan Stok Menipis</div>
            <div class="mt-2 text-2xl font-semibold tabular-nums {{ $summary['low_stock_count'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                {{ $summary['low_stock_count'] }} <span class="text-sm font-normal text-slate-500">item</span>
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Tusukan Siap Jual</div>
            <div class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">
                {{ number_format($summary['total_tusukan'], 0, ',', '.') }} <span class="text-sm font-normal text-slate-500">tusuk</span>
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Estimasi Nilai Persediaan</div>
            <div class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">
                Rp {{ number_format($summary['estimasi_nilai'], 0, ',', '.') }}
            </div>
        </div>
    </section>

    {{-- Filters --}}
    <section class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('inventory.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <label for="search" class="block text-xs font-medium text-slate-600 mb-1">Cari Kode / Nama Item</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Contoh: SAT-DGG atau Bumbu Kacang..."
                    class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                >
            </div>
            <div class="sm:col-span-3">
                <label for="kategori" class="block text-xs font-medium text-slate-600 mb-1">Kategori</label>
                <select id="kategori" name="kategori" class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                    <option value="">Semua Kategori</option>
                    <option value="tusukan" @selected(request('kategori') === 'tusukan')>Tusukan</option>
                    <option value="bumbu" @selected(request('kategori') === 'bumbu')>Bumbu</option>
                    <option value="kemasan" @selected(request('kategori') === 'kemasan')>Kemasan</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="status" class="block text-xs font-medium text-slate-600 mb-1">Status Stok</label>
                <select id="status" name="status" class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                    <option value="">Semua</option>
                    <option value="low" @selected(request('status') === 'low')>Stok Menipis</option>
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium transition-colors">
                    Filter
                </button>
                @if (request()->hasAny(['search', 'kategori', 'status']))
                    <a href="{{ route('inventory.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-sm font-medium">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- Inventory Table --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 id="inventory-table-heading" class="text-sm font-semibold text-slate-900">Daftar Stok Fisik Bahan &amp; Tusukan</h2>
            <span class="text-xs text-slate-500 tabular-nums">{{ $items->total() }} item terdaftar</span>
        </div>

        <div tabindex="0" role="region" aria-labelledby="inventory-table-heading" class="table-wrapper">
            <table class="data-table responsive-stack text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 text-left border-b border-slate-200">Item &amp; Kode</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Kategori</th>
                        <th scope="col" class="px-4 py-3 text-right border-b border-slate-200">Stok Tersedia</th>
                        <th scope="col" class="px-4 py-3 text-right border-b border-slate-200">Batas Minimum</th>
                        <th scope="col" class="px-4 py-3 text-right border-b border-slate-200">Modal / Satuan</th>
                        <th scope="col" class="px-4 py-3 text-center border-b border-slate-200">Status</th>
                        <th scope="col" class="px-5 py-3 text-right border-b border-slate-200">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-50/70">
                            <th scope="row" class="px-5 py-3.5">
                                <div class="font-medium text-slate-900">{{ $item->nama_item }}</div>
                                <div class="text-xs font-mono text-slate-400">{{ $item->kode_item }}</div>
                            </th>
                            <td data-label="Kategori" class="px-4 py-3.5">
                                <span class="inline-flex px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 capitalize">
                                    {{ $item->kategori }}
                                </span>
                            </td>
                            <td data-label="Stok Tersedia" class="px-4 py-3.5 text-right tabular-nums font-semibold {{ $item->isLowStock() ? 'text-rose-600' : 'text-slate-900' }}">
                                {{ $item->formattedStock() }} <span class="text-xs font-normal text-slate-500">{{ $item->satuan }}</span>
                            </td>
                            <td data-label="Batas Minimum" class="px-4 py-3.5 text-right tabular-nums text-slate-500">
                                {{ $item->formattedStock((float) $item->batas_minimum) }} {{ $item->satuan }}
                            </td>
                            <td data-label="Modal / Satuan" class="px-4 py-3.5 text-right tabular-nums text-slate-700">
                                Rp {{ number_format($item->harga_modal_per_satuan, 0, ',', '.') }}
                            </td>
                            <td data-label="Status" class="px-4 py-3.5 text-center">
                                @if ($item->isLowStock())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                        Stok Kritis
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        Aman
                                    </span>
                                @endif
                            </td>
                            <td data-label="Aksi" class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                                    <button
                                        type="button"
                                        data-open-adjust
                                        data-adjust-url="{{ route('inventory.adjust-stock', $item) }}"
                                        data-item-name="{{ $item->nama_item }}"
                                        data-item-kode="{{ $item->kode_item }}"
                                        data-item-satuan="{{ $item->satuan }}"
                                        data-item-kategori="{{ $item->kategori }}"
                                        data-item-stok="{{ $item->formattedStock() }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold transition-colors"
                                    >
                                        + Stok / Produksi
                                    </button>
                                    <a
                                        href="{{ route('inventory.edit', $item) }}"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition-colors"
                                    >
                                        Edit
                                    </a>
                                    <button
                                        type="button"
                                        data-confirm-delete-url="{{ route('inventory.destroy', $item) }}"
                                        data-confirm-delete-message="Hapus item stok {{ $item->nama_item }} ({{ $item->kode_item }}) beserta riwayat lognya?"
                                        class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-xs font-medium transition-colors"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                                Tidak ada data stok yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50">
                {{ $items->links() }}
            </div>
        @endif
    </section>

    {{-- Native <dialog> Modal: Input Stok Masuk / Produksi Dapur / Rusak --}}
    <dialog
        id="adjust-stock-dialog"
        closedby="any"
        aria-labelledby="adjust-stock-title"
        class="p-0 rounded-2xl border border-slate-200 bg-white shadow-xl w-full max-w-lg m-auto"
    >
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 id="adjust-stock-title" class="text-base font-semibold text-slate-900">
                    Input Stok Masuk / Produksi Dapur
                </h2>
                <p id="adjust-stock-subtitle" class="text-xs text-slate-500 mt-0.5"></p>
            </div>
            <form method="dialog">
                <button
                    type="submit"
                    aria-label="Tutup dialog"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </form>
        </div>

        <form id="adjust-stock-form" method="POST" action="#" class="p-6 space-y-4">
            @csrf

            <div>
                <label for="adjust-jenis-mutasi" class="block text-sm font-medium text-slate-700 mb-1.5">Jenis Mutasi</label>
                <select
                    id="adjust-jenis-mutasi"
                    name="jenis_mutasi"
                    required
                    class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                >
                    <option value="produksi_dapur">Produksi Dapur (+ Tambah Stok Hasil Tusukan/Olahan)</option>
                    <option value="masuk">Stok Masuk / Pembelian Bahan (+ Tambah Stok)</option>
                    <option value="rusak_basi">Rusak / Basi / Sortir (- Kurangi Stok)</option>
                </select>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="adjust-jumlah" class="block text-sm font-medium text-slate-700">
                        Jumlah (<span id="adjust-satuan-label">unit</span>)
                    </label>
                    <div id="adjust-quick-presets" class="flex items-center gap-1.5"></div>
                </div>
                <input
                    id="adjust-jumlah"
                    type="number"
                    name="jumlah"
                    step="1"
                    min="1"
                    required
                    autofocus
                    placeholder="Contoh: 20"
                    class="block w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-indigo-600 focus:ring-indigo-600"
                >
            </div>

            <div>
                <label for="adjust-keterangan" class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan (Opsional)</label>
                <input
                    id="adjust-keterangan"
                    type="text"
                    name="keterangan"
                    maxlength="255"
                    placeholder="Contoh: Produksi tusukan pagi shift 1"
                    class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                >
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    id="adjust-cancel-btn"
                    class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition-colors"
                >
                    Simpan Mutasi Stok
                </button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('adjust-stock-dialog');
    const form = document.getElementById('adjust-stock-form');
    const subtitle = document.getElementById('adjust-stock-subtitle');
    const jenisSelect = document.getElementById('adjust-jenis-mutasi');
    const jumlahInput = document.getElementById('adjust-jumlah');
    const satuanLabel = document.getElementById('adjust-satuan-label');
    const presetsContainer = document.getElementById('adjust-quick-presets');
    const cancelBtn = document.getElementById('adjust-cancel-btn');

    if (cancelBtn && dialog) {
        cancelBtn.addEventListener('click', () => dialog.close());
    }

    document.querySelectorAll('[data-open-adjust]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const url = btn.dataset.adjustUrl;
            const name = btn.dataset.itemName;
            const kode = btn.dataset.itemKode;
            const satuan = btn.dataset.itemSatuan;
            const kategori = btn.dataset.itemKategori;
            const stok = btn.dataset.itemStok;

            form.action = url;
            subtitle.textContent = `${name} (${kode}) — Stok saat ini: ${stok} ${satuan}`;
            satuanLabel.textContent = satuan;
            jenisSelect.value = kategori === 'tusukan' ? 'produksi_dapur' : 'masuk';
            jumlahInput.value = '';

            if (satuan === 'kg') {
                jumlahInput.min = '0.001';
                jumlahInput.step = '0.001';
                jumlahInput.placeholder = 'Contoh: 2.5';
            } else {
                jumlahInput.min = '1';
                jumlahInput.step = '1';
                jumlahInput.placeholder = satuan === 'tusuk' ? 'Contoh: 500' : 'Contoh: 20';
            }

            const presets = satuan === 'tusuk'
                ? [500, 1000, 2000]
                : (satuan === 'kg' ? [5, 10, 25] : [25, 100, 250]);

            presetsContainer.innerHTML = '';
            presets.forEach((val) => {
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.textContent = `+${val}`;
                chip.className = 'px-2 py-0.5 rounded bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-[11px] font-semibold text-slate-600 tabular-nums transition-colors';
                chip.addEventListener('click', () => {
                    jumlahInput.value = val;
                    jumlahInput.focus();
                });
                presetsContainer.appendChild(chip);
            });

            dialog.showModal();
        });
    });
});
</script>
@endpush