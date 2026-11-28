@extends('layouts.app')

@section('title', 'Pengeluaran Operasional')
@section('page-title', 'Pengeluaran Operasional & Bahan Baku')
@section('page-subtitle', 'Catat dan pantau seluruh biaya belanja bahan, operasional dapur, dan perlengkapan')

@section('header-actions')
    <a
        href="{{ route('expenses.create') }}"
        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-medium shadow-xs transition-colors"
    >
        + Catat Pengeluaran
    </a>
@endsection

@section('content')
    {{-- Summary Strip --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Pengeluaran (Sesuai Filter)</div>
            <div class="mt-2 text-2xl font-semibold text-rose-600 tabular-nums">
                Rp {{ number_format($totalFilteredNominal, 0, ',', '.') }}
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Jumlah Catatan Pengeluaran</div>
            <div class="mt-2 text-2xl font-semibold text-slate-900 tabular-nums">
                {{ number_format($totalFilteredCount, 0, ',', '.') }} <span class="text-sm font-normal text-slate-500">transaksi</span>
            </div>
        </div>
    </section>

    {{-- Filters --}}
    <section class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
        <form method="GET" action="{{ route('expenses.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-4">
                <label for="search" class="block text-xs font-medium text-slate-600 mb-1">Cari Pengeluaran</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Contoh: Daging ayam, arang, besek..."
                    class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                >
            </div>
            <div class="sm:col-span-2">
                <label for="kategori" class="block text-xs font-medium text-slate-600 mb-1">Kategori</label>
                <select id="kategori" name="kategori" class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                    <option value="">Semua</option>
                    <option value="Bahan Baku" @selected(request('kategori') === 'Bahan Baku')>Bahan Baku</option>
                    <option value="Operasional" @selected(request('kategori') === 'Operasional')>Operasional</option>
                    <option value="Perlengkapan" @selected(request('kategori') === 'Perlengkapan')>Perlengkapan</option>
                    <option value="Lainnya" @selected(request('kategori') === 'Lainnya')>Lainnya</option>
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
                @if (request()->hasAny(['search', 'kategori', 'dari', 'sampai']))
                    <a href="{{ route('expenses.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-sm font-medium">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- Expenses Table --}}
    <section class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 id="expenses-table-heading" class="text-sm font-semibold text-slate-900">Daftar Pengeluaran</h2>
            <span class="text-xs text-slate-500 tabular-nums">{{ $expenses->total() }} catatan</span>
        </div>

        <div tabindex="0" role="region" aria-labelledby="expenses-table-heading" class="table-wrapper">
            <table class="data-table responsive-stack text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 text-left border-b border-slate-200">Pengeluaran</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Tanggal</th>
                        <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Kategori</th>
                        <th scope="col" class="px-4 py-3 text-right border-b border-slate-200">Nominal</th>
                        <th scope="col" class="px-5 py-3 text-right border-b border-slate-200">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($expenses as $expense)
                        <tr class="hover:bg-slate-50/70">
                            <th scope="row" class="px-5 py-3.5">
                                <div class="font-medium text-slate-900">{{ $expense->nama_pengeluaran }}</div>
                                @if ($expense->keterangan)
                                    <div class="text-xs text-slate-400 truncate max-w-md">{{ $expense->keterangan }}</div>
                                @endif
                            </th>
                            <td data-label="Tanggal" class="px-4 py-3.5 tabular-nums text-slate-600 whitespace-nowrap">
                                {{ $expense->tanggal_pengeluaran->format('d M Y') }}
                            </td>
                            <td data-label="Kategori" class="px-4 py-3.5">
                                <span class="inline-flex px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                    {{ $expense->kategori }}
                                </span>
                            </td>
                            <td data-label="Nominal" class="px-4 py-3.5 text-right tabular-nums font-semibold text-rose-600 whitespace-nowrap">
                                Rp {{ number_format($expense->nominal, 0, ',', '.') }}
                            </td>
                            <td data-label="Aksi" class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('expenses.edit', $expense) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium">
                                        Edit
                                    </a>
                                    <button
                                        type="button"
                                        data-confirm-delete-url="{{ route('expenses.destroy', $expense) }}"
                                        data-confirm-delete-message="Hapus catatan pengeluaran '{{ $expense->nama_pengeluaran }}' sebesar Rp {{ number_format($expense->nominal, 0, ',', '.') }}?"
                                        class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-xs font-medium"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">
                                Tidak ada catatan pengeluaran yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($expenses->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50">
                {{ $expenses->links() }}
            </div>
        @endif
    </section>
@endsection
