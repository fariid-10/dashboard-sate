@extends('layouts.app')

@section('title', 'Edit Pengeluaran')
@section('page-title', 'Edit Catatan Pengeluaran')
@section('page-subtitle', 'Perbarui nominal, kategori, atau tanggal pengeluaran operasional')

@section('content')
    <div class="max-w-2xl bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-sm font-semibold text-slate-900">Perbarui Pengeluaran</h2>
        </div>

        <form method="POST" action="{{ route('expenses.update', $expense) }}" class="p-6 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="nama_pengeluaran" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Pengeluaran</label>
                <input
                    id="nama_pengeluaran"
                    type="text"
                    name="nama_pengeluaran"
                    value="{{ old('nama_pengeluaran', $expense->nama_pengeluaran) }}"
                    required
                    class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="kategori" class="block text-sm font-medium text-slate-700 mb-1.5">Kategori</label>
                    <select id="kategori" name="kategori" required class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                        <option value="Bahan Baku" @selected(old('kategori', $expense->kategori) === 'Bahan Baku')>Bahan Baku</option>
                        <option value="Operasional" @selected(old('kategori', $expense->kategori) === 'Operasional')>Operasional</option>
                        <option value="Perlengkapan" @selected(old('kategori', $expense->kategori) === 'Perlengkapan')>Perlengkapan</option>
                        <option value="Lainnya" @selected(old('kategori', $expense->kategori) === 'Lainnya')>Lainnya</option>
                    </select>
                </div>

                <div>
                    <label for="nominal" class="block text-sm font-medium text-slate-700 mb-1.5">Nominal (Rp)</label>
                    <input
                        id="nominal"
                        type="number"
                        name="nominal"
                        min="1"
                        value="{{ old('nominal', $expense->nominal) }}"
                        required
                        class="block w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-indigo-600 focus:ring-indigo-600"
                    >
                </div>

                <div>
                    <label for="tanggal_pengeluaran" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal</label>
                    <input
                        id="tanggal_pengeluaran"
                        type="date"
                        name="tanggal_pengeluaran"
                        value="{{ old('tanggal_pengeluaran', $expense->tanggal_pengeluaran->toDateString()) }}"
                        required
                        class="block w-full rounded-lg border-slate-300 text-sm tabular-nums focus:border-indigo-600 focus:ring-indigo-600"
                    >
                </div>
            </div>

            <div>
                <label for="keterangan" class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan (Opsional)</label>
                <textarea
                    id="keterangan"
                    name="keterangan"
                    rows="3"
                    class="block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600"
                >{{ old('keterangan', $expense->keterangan) }}</textarea>
            </div>

            <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2.5">
                <a href="{{ route('expenses.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
