@extends('layouts.app')

@section('title', 'Riwayat Mutasi Stok')
@section('page-title', 'Kartu Stok & Riwayat Mutasi')
@section('page-subtitle', 'Audit trail lengkap setiap penambahan produksi dapur, restock, pemotongan penjualan, dan rusak/basi')

@section('header-actions')
    <a
        href="{{ route('inventory.index') }}"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-medium transition-colors"
    >
        &larr; Daftar Stok
    </a>
@endsection

@section('content')
    <section class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('stock-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-3">
                <label for="inventory_item_id" class="block text-xs font-medium text-slate-600 mb-1">Item Bahan</label>
                <select id="inventory_item_id" name="inventory_item_id" class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                    <option value="">Semua Item</option>
                    @foreach ($inventoryItems as $inv)
                        <option value="{{ $inv->id }}" @selected((string) request('inventory_item_id') === (string) $inv->id)>
                            {{ $inv->nama_item }} ({{ $inv->kode_item }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <label for="jenis_mutasi" class="block text-xs font-medium text-slate-600 mb-1">Jenis Mutasi</label>
                <select id="jenis_mutasi" name="jenis_mutasi" class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                    <option value="">Semua Jenis</option>
                    <option value="masuk" @selected(request('jenis_mutasi') === 'masuk')>Stok Masuk</option>
                    <option value="produksi_dapur" @selected(request('jenis_mutasi') === 'produksi_dapur')>Produksi Dapur</option>
                    <option value="keluar_penjualan" @selected(request('jenis_mutasi') === 'keluar_penjualan')>Keluar Penjualan</option>
                    <option value="rusak_basi" @selected(request('jenis_mutasi') === 'rusak_basi')>Rusak / Basi</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="dari" class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal</label>
                <input id="dari" type="date" name="dari" value="{{ request('dari') }}" class="block w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-indigo-600 focus:ring-indigo-600">
            </div>
            <div class="sm:col-span-2">
                <label for="sampai" class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                <input id="sampai" type="date" name="sampai" value="{{ request('sampai') }}" class="block w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-indigo-600 focus:ring-indigo-600">
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium">
                    Filter
                </button>
                @if (request()->hasAny(['inventory_item_id', 'jenis_mutasi', 'dari', 'sampai']))
                    <a href="{{ route('stock-logs.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-sm font-medium">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 id="stock-logs-heading" class="text-sm font-semibold text-slate-900">Log Mutasi Persediaan</h2>
            <span class="text-xs text-slate-500 tabular-nums">{{ $logs->total() }} catatan</span>
        </div>

        <div tabindex="0" role="region" aria-labelledby="stock-logs-heading" class="table-wrapper">
            <table class="data-table responsive-stack text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 text-left border-b border-slate-200">Waktu</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Item Bahan</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Jenis Mutasi</th>
                        <th scope="col" class="px-4 py-3 text-right border-b border-slate-200">Jumlah</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Keterangan</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Operator</th>
                        <th scope="col" class="px-5 py-3 text-right border-b border-slate-200">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        @php
                            $isAddition = in_array($log->jenis_mutasi, ['masuk', 'produksi_dapur'], true);
                            $badgeMap = [
                                'masuk' => ['Stok Masuk', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                'produksi_dapur' => ['Produksi Dapur', 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                                'keluar_penjualan' => ['Keluar Penjualan', 'bg-slate-100 text-slate-700 border-slate-200'],
                                'rusak_basi' => ['Rusak / Basi', 'bg-rose-50 text-rose-700 border-rose-200'],
                            ];
                            [$badgeLabel, $badgeClass] = $badgeMap[$log->jenis_mutasi] ?? [$log->jenis_mutasi, 'bg-slate-100 text-slate-700 border-slate-200'];
                            $formattedQty = $log->inventoryItem
                                ? $log->inventoryItem->formattedStock((float) $log->jumlah)
                                : number_format((float) $log->jumlah, 3, ',', '.');
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <th scope="row" class="px-5 py-3.5 tabular-nums text-slate-700 whitespace-nowrap">
                                {{ $log->created_at->format('d M Y, H:i') }}
                            </th>
                            <td data-label="Item Bahan" class="px-4 py-3.5">
                                <div class="font-medium text-slate-900">{{ $log->inventoryItem?->nama_item ?? '-' }}</div>
                                <div class="text-xs font-mono text-slate-400">{{ $log->inventoryItem?->kode_item }}</div>
                            </td>
                            <td data-label="Jenis Mutasi" class="px-4 py-3.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $badgeClass }}">
                                    {{ $badgeLabel }}
                                </span>
                            </td>
                            <td data-label="Jumlah" class="px-4 py-3.5 text-right tabular-nums font-semibold {{ $isAddition ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $isAddition ? '+' : '-' }}{{ $formattedQty }}
                                <span class="text-xs font-normal text-slate-500">{{ $log->inventoryItem?->satuan }}</span>
                            </td>
                            <td data-label="Keterangan" class="px-4 py-3.5 text-slate-600">
                                {{ $log->keterangan ?: '-' }}
                            </td>
                            <td data-label="Operator" class="px-4 py-3.5 text-slate-500 text-xs">
                                {{ $log->user?->name ?? 'Sistem' }}
                            </td>
                            <td data-label="Aksi" class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if ($log->jenis_mutasi !== 'keluar_penjualan')
                                    <button
                                        type="button"
                                        data-confirm-delete-url="{{ route('stock-logs.destroy', $log) }}"
                                        data-confirm-delete-message="Hapus catatan mutasi {{ $log->inventoryItem?->nama_item }} ({{ $isAddition ? '+' : '-' }}{{ $formattedQty }} {{ $log->inventoryItem?->satuan }})? Stok tersedia akan otomatis disesuaikan kembali."
                                        class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-xs font-medium transition-colors"
                                    >
                                        Hapus
                                    </button>
                                @else
                                    <span class="text-xs text-slate-400">Otomatis POS</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                                Belum ada riwayat mutasi stok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50">
                {{ $logs->links() }}
            </div>
        @endif
    </section>
@endsection