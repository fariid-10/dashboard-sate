@extends('layouts.app')

@section('title', 'Produk & Komposisi Resep')
@section('page-title', 'Produk & Komposisi Pemotong Stok')
@section('page-subtitle', 'Kelola daftar menu jual beserta resep Bill of Materials (BOM) untuk pemotongan stok otomatis')

@section('header-actions')
    <a
        href="{{ route('products.create') }}"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-medium shadow-xs transition-colors"
    >
        + Produk Baru
    </a>
@endsection

@section('content')
    <section class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('products.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-6">
                <label for="search" class="block text-xs font-medium text-slate-600 mb-1">Cari Nama Produk</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Contoh: Paket Sate Campur..."
                    class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                >
            </div>
            <div class="sm:col-span-4">
                <label for="kategori" class="block text-xs font-medium text-slate-600 mb-1">Kategori Produk</label>
                <select id="kategori" name="kategori" class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                    <option value="">Semua Kategori</option>
                    <option value="Paket Sate" @selected(request('kategori') === 'Paket Sate')>Paket Sate</option>
                    <option value="Satuan" @selected(request('kategori') === 'Satuan')>Satuan</option>
                    <option value="Pelengkap" @selected(request('kategori') === 'Pelengkap')>Pelengkap</option>
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium">
                    Filter
                </button>
                @if (request()->hasAny(['search', 'kategori']))
                    <a href="{{ route('products.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-sm font-medium">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 id="products-table-heading" class="text-sm font-semibold text-slate-900">Daftar Produk &amp; Resep Pemotong Stok</h2>
            <span class="text-xs text-slate-500 tabular-nums">{{ $products->total() }} produk</span>
        </div>

        <div tabindex="0" role="region" aria-labelledby="products-table-heading" class="table-wrapper">
            <table class="data-table responsive-stack text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 text-left border-b border-slate-200">Nama Produk</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Kategori</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Komposisi Resep (BOM)</th>
                        <th scope="col" class="px-4 py-3 text-right border-b border-slate-200">Est. Modal (HPP)</th>
                        <th scope="col" class="px-4 py-3 text-right border-b border-slate-200">Harga Jual</th>
                        <th scope="col" class="px-4 py-3 text-center border-b border-slate-200">Status</th>
                        <th scope="col" class="px-5 py-3 text-right border-b border-slate-200">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        @php
                            $estModal = $product->compositions->sum(function ($comp) {
                                return (float) $comp->jumlah_pakai * (int) ($comp->inventoryItem?->harga_modal_per_satuan ?? 0);
                            });
                            $estMargin = $product->harga_jual - $estModal;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <th scope="row" class="px-5 py-3.5">
                                <div class="font-medium text-slate-900">{{ $product->nama_produk }}</div>
                                <div class="text-xs text-slate-400 tabular-nums">{{ $product->compositions->count() }} komponen bahan</div>
                            </th>
                            <td data-label="Kategori" class="px-4 py-3.5">
                                <span class="inline-flex px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                    {{ $product->kategori }}
                                </span>
                            </td>
                            <td data-label="Komposisi Resep" class="px-4 py-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($product->compositions as $comp)
                                        @if ($comp->inventoryItem)
                                            @if ($comp->inventoryItem->kategori === 'kemasan')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-xs text-amber-800 tabular-nums">
                                                    <span class="font-medium text-amber-700">Kemasan:</span>
                                                    <span>{{ $comp->inventoryItem->nama_item }}</span>
                                                    <span class="font-semibold">{{ $comp->inventoryItem->formattedStock((float) $comp->jumlah_pakai) }} {{ $comp->inventoryItem->satuan }}</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-50 border border-slate-200 text-xs text-slate-700 tabular-nums">
                                                    <span class="font-medium">{{ $comp->inventoryItem->nama_item }}</span>
                                                    <span class="text-indigo-600 font-semibold">{{ $comp->inventoryItem->formattedStock((float) $comp->jumlah_pakai) }} {{ $comp->inventoryItem->satuan }}</span>
                                                </span>
                                            @endif
                                        @endif
                                    @endforeach
                                </div>
                            </td>
                            <td data-label="Est. Modal" class="px-4 py-3.5 text-right tabular-nums text-slate-600">
                                Rp {{ number_format($estModal, 0, ',', '.') }}
                            </td>
                            <td data-label="Harga Jual" class="px-4 py-3.5 text-right tabular-nums">
                                <div class="font-semibold text-slate-900">Rp {{ number_format($product->harga_jual, 0, ',', '.') }}</div>
                                <div class="text-[11px] {{ $estMargin >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    Margin Rp {{ number_format($estMargin, 0, ',', '.') }}
                                </div>
                            </td>
                            <td data-label="Status" class="px-4 py-3.5 text-center">
                                @if ($product->is_active)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500 border border-slate-200">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td data-label="Aksi" class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('products.edit', $product) }}"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium"
                                    >
                                        Edit Resep
                                    </a>
                                    <button
                                        type="button"
                                        data-confirm-delete-url="{{ route('products.destroy', $product) }}"
                                        data-confirm-delete-message="Hapus produk {{ $product->nama_produk }} beserta seluruh komposisi resepnya?"
                                        class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-xs font-medium"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                                Belum ada produk terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50">
                {{ $products->links() }}
            </div>
        @endif
    </section>
@endsection
