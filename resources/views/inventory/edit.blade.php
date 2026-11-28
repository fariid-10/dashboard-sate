@extends('layouts.app')

@section('title', 'Edit Item Stok')
@section('page-title', 'Edit Item Stok — ' . $item->nama_item)
@section('page-subtitle', 'Perbarui spesifikasi, batas minimum peringatan, atau koreksi stok fisik')

@section('content')
    <div class="max-w-2xl bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Form Perubahan Item</h2>
            <span class="text-xs font-mono text-slate-500">{{ $item->kode_item }}</span>
        </div>

        <form method="POST" action="{{ route('inventory.update', $item) }}" class="p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="kode_item" class="block text-sm font-medium text-slate-700 mb-1.5">Kode Item</label>
                    <input
                        id="kode_item"
                        type="text"
                        name="kode_item"
                        value="{{ old('kode_item', $item->kode_item) }}"
                        required
                        class="block w-full rounded-lg border-slate-300 text-sm uppercase font-mono focus:border-indigo-600 focus:ring-indigo-600"
                    >
                </div>

                <div>
                    <label for="nama_item" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Item</label>
                    <input
                        id="nama_item"
                        type="text"
                        name="nama_item"
                        value="{{ old('nama_item', $item->nama_item) }}"
                        required
                        class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                    >
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="kategori" class="block text-sm font-medium text-slate-700 mb-1.5">Kategori</label>
                    <select id="kategori" name="kategori" required class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                        <option value="tusukan" @selected(old('kategori', $item->kategori) === 'tusukan')>Tusukan</option>
                        <option value="bumbu" @selected(old('kategori', $item->kategori) === 'bumbu')>Bumbu</option>
                        <option value="kemasan" @selected(old('kategori', $item->kategori) === 'kemasan')>Kemasan</option>
                    </select>
                </div>

                <div>
                    <label for="satuan" class="block text-sm font-medium text-slate-700 mb-1.5">Satuan Ukur</label>
                    <select id="satuan" name="satuan" required class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                        <option value="tusuk" @selected(old('satuan', $item->satuan) === 'tusuk')>tusuk</option>
                        <option value="kg" @selected(old('satuan', $item->satuan) === 'kg')>kg</option>
                        <option value="pcs" @selected(old('satuan', $item->satuan) === 'pcs')>pcs</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="stok_tersedia" class="block text-sm font-medium text-slate-700 mb-1.5">Stok Tersedia</label>
                    <input
                        id="stok_tersedia"
                        type="number"
                        name="stok_tersedia"
                        step="0.001"
                        min="0"
                        value="{{ old('stok_tersedia', (float) $item->stok_tersedia) }}"
                        required
                        class="block w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-indigo-600 focus:ring-indigo-600"
                    >
                    <p class="mt-1 text-[11px] text-slate-400">Selisih otomatis dicatat di kartu stok.</p>
                </div>

                <div>
                    <label for="batas_minimum" class="block text-sm font-medium text-slate-700 mb-1.5">Batas Minimum</label>
                    <input
                        id="batas_minimum"
                        type="number"
                        name="batas_minimum"
                        step="0.001"
                        min="0"
                        value="{{ old('batas_minimum', (float) $item->batas_minimum) }}"
                        required
                        class="block w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-indigo-600 focus:ring-indigo-600"
                    >
                </div>

                <div>
                    <label for="harga_modal_per_satuan" class="block text-sm font-medium text-slate-700 mb-1.5">Harga Modal / Satuan (Rp)</label>
                    <input
                        id="harga_modal_per_satuan"
                        type="number"
                        name="harga_modal_per_satuan"
                        min="0"
                        value="{{ old('harga_modal_per_satuan', $item->harga_modal_per_satuan) }}"
                        required
                        class="block w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-indigo-600 focus:ring-indigo-600"
                    >
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2.5">
                <a href="{{ route('inventory.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
