@extends('layouts.app')

@section('title', 'Transaksi Penjualan')
@section('page-title', 'Transaksi Penjualan & Pemasukan')
@section('page-subtitle', 'Catatan omzet harian bersifat permanen dengan pemotongan stok bahan otomatis berbasis komposisi produk')

@section('content')
    {{-- Filtered Summary --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Pemasukan (Sesuai Filter)</div>
            <div class="mt-2 text-2xl font-semibold text-emerald-600 tabular-nums">
                Rp {{ number_format($totalFilteredRevenue, 0, ',', '.') }}
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Jumlah Transaksi</div>
            <div class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">
                {{ number_format($totalFilteredCount, 0, ',', '.') }} <span class="text-sm font-normal text-slate-500">invoice</span>
            </div>
        </div>
    </section>

    {{-- Filters --}}
    <section class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('sales.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-4">
                <label for="search" class="block text-xs font-medium text-slate-600 mb-1">Cari Invoice / Catatan</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Contoh: INV-2026..."
                    class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                >
            </div>
            <div class="sm:col-span-2">
                <label for="metode_pembayaran" class="block text-xs font-medium text-slate-600 mb-1">Metode</label>
                <select id="metode_pembayaran" name="metode_pembayaran" class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                    <option value="">Semua</option>
                    <option value="Tunai" @selected(request('metode_pembayaran') === 'Tunai')>Tunai</option>
                    <option value="QRIS" @selected(request('metode_pembayaran') === 'QRIS')>QRIS</option>
                    <option value="Transfer" @selected(request('metode_pembayaran') === 'Transfer')>Transfer</option>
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
                @if (request()->hasAny(['search', 'metode_pembayaran', 'dari', 'sampai']))
                    <a href="{{ route('sales.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-sm font-medium">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- Sales Table (Read-Only after creation — no edit/delete actions) --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <h2 id="sales-table-heading" class="text-sm font-semibold text-slate-900">Riwayat Transaksi Penjualan</h2>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 border border-slate-200">
                    <svg class="w-3 h-3 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                    Terkunci (Permanen)
                </span>
            </div>
            <span class="text-xs text-slate-500 tabular-nums">Halaman {{ $sales->currentPage() }} dari {{ $sales->lastPage() }}</span>
        </div>

        <div tabindex="0" role="region" aria-labelledby="sales-table-heading" class="table-wrapper">
            <table class="data-table responsive-stack text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 text-left border-b border-slate-200">Nomor Invoice</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Tanggal</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Ringkasan Item</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Metode</th>
                        <th scope="col" class="px-5 py-3 text-right border-b border-slate-200">Total Pemasukan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sales as $sale)
                        <tr class="hover:bg-slate-50/70">
                            <th scope="row" class="px-5 py-3.5">
                                <a href="{{ route('sales.show', $sale) }}" class="font-mono text-xs font-semibold text-indigo-600 hover:text-indigo-700 hover:underline">
                                    {{ $sale->nomor_invoice }}
                                </a>
                                <div class="text-xs text-slate-400">{{ $sale->user?->name ?? 'Admin' }}</div>
                            </th>
                            <td data-label="Tanggal" class="px-4 py-3.5 tabular-nums text-slate-600 whitespace-nowrap">
                                {{ $sale->tanggal_transaksi->format('d M Y') }}
                            </td>
                            <td data-label="Item Terjual" class="px-4 py-3.5">
                                <div class="text-xs text-slate-700 space-y-0.5">
                                    @foreach ($sale->items->take(2) as $item)
                                        <div>
                                            <span class="font-semibold tabular-nums">{{ $item->qty_terjual }}x</span>
                                            {{ $item->product?->nama_produk ?? 'Produk' }}
                                        </div>
                                    @endforeach
                                    @if ($sale->items->count() > 2)
                                        <div class="text-slate-400">+{{ $sale->items->count() - 2 }} item lainnya</div>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Metode" class="px-4 py-3.5">
                                <span class="inline-flex px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                    {{ $sale->metode_pembayaran }}
                                </span>
                            </td>
                            <td data-label="Total Pemasukan" class="px-5 py-3.5 text-right tabular-nums font-semibold text-emerald-600 whitespace-nowrap">
                                Rp {{ number_format($sale->total_pemasukan, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">
                                Belum ada data transaksi penjualan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sales->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50">
                {{ $sales->links() }}
            </div>
        @endif
    </section>
@endsection
