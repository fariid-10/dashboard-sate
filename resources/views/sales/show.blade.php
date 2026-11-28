@extends('layouts.app')

@section('title', 'Detail Invoice ' . $sale->nomor_invoice)
@section('page-title', 'Detail Transaksi ' . $sale->nomor_invoice)
@section('page-subtitle', 'Rincian produk terjual, metode pembayaran, dan bahan baku yang terpotong')

@section('header-actions')
    <a href="{{ route('sales.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-medium">
        &larr; Kembali
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Invoice Detail --}}
        <div class="lg:col-span-8 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="text-xs text-slate-500">Nomor Invoice</div>
                    <div class="font-mono text-base font-semibold text-slate-900">{{ $sale->nomor_invoice }}</div>
                </div>
                <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Lunas &middot; {{ $sale->metode_pembayaran }}
                </span>
            </div>

            <div tabindex="0" role="region" aria-label="Rincian item terjual" class="table-wrapper">
                <table class="data-table text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left border-b border-slate-200">Produk</th>
                            <th scope="col" class="px-4 py-3 text-right border-b border-slate-200">Harga Satuan</th>
                            <th scope="col" class="px-4 py-3 text-right border-b border-slate-200">Qty</th>
                            <th scope="col" class="px-6 py-3 text-right border-b border-slate-200">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sale->items as $item)
                            <tr>
                                <th scope="row" class="px-6 py-3.5 text-slate-900 font-medium">
                                    {{ $item->product?->nama_produk ?? 'Produk terhapus' }}
                                </th>
                                <td class="px-4 py-3.5 text-right tabular-nums text-slate-600">
                                    Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-slate-900 font-medium">
                                    {{ number_format($item->qty_terjual, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-3.5 text-right tabular-nums font-semibold text-slate-900">
                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 border-t border-slate-200">
                        <tr>
                            <th scope="row" colspan="3" class="px-6 py-3.5 text-right text-sm font-semibold text-slate-700">
                                Total Pemasukan
                            </th>
                            <td class="px-6 py-3.5 text-right text-base font-bold text-emerald-600 tabular-nums">
                                Rp {{ number_format($sale->total_pemasukan, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Meta Info --}}
        <div class="lg:col-span-4 space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-2xs space-y-3 text-sm">
                <h2 class="font-semibold text-slate-900">Metadata Transaksi</h2>
                <dl class="divide-y divide-slate-100">
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">Tanggal</dt>
                        <dd class="font-medium text-slate-900 tabular-nums">{{ $sale->tanggal_transaksi->format('d M Y') }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">Metode Bayar</dt>
                        <dd class="font-medium text-slate-900">{{ $sale->metode_pembayaran }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">Dicatat Oleh</dt>
                        <dd class="font-medium text-slate-900">{{ $sale->user?->name ?? '-' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">Catatan</dt>
                        <dd class="text-slate-700 text-right">{{ $sale->catatan ?: '-' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
@endsection
