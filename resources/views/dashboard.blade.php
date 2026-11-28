@extends('layouts.app')

@section('title', 'Dashboard Analitik')
@section('page-title', 'Dashboard Analitik & Operasional')
@section('page-subtitle', 'Ringkasan performa keuangan, tren penjualan, dan ketersediaan stok — ' . $currentMonthLabel)

@section('header-actions')
    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center">
        <label for="dashboard-year" class="sr-only">Pilih Tahun Analitik</label>
        <select
            id="dashboard-year"
            name="year"
            onchange="this.form.submit()"
            class="rounded-lg border-slate-300 bg-white text-xs sm:text-sm font-medium text-slate-700 py-1.5 pl-3 pr-8 shadow-xs focus:border-indigo-600 focus:ring-indigo-600 tabular-nums"
        >
            @foreach ($availableYears as $yr)
                <option value="{{ $yr }}" @selected($yr === $currentYear)>Tahun {{ $yr }}</option>
            @endforeach
        </select>
    </form>
@endsection

@section('content')
    {{-- KPI Cards --}}
    <section aria-label="Indikator Kinerja Utama" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- KPI 1: Pemasukan Bulan Ini --}}
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Pemasukan Bulan Ini</span>
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                Rp {{ number_format($pemasukanBulanIni, 0, ',', '.') }}
            </div>
            <div class="mt-2 flex items-center gap-2 text-xs">
                @if ($pemasukanDelta !== null)
                    <span class="inline-flex items-center font-medium tabular-nums {{ $pemasukanDelta >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $pemasukanDelta >= 0 ? '+' : '' }}{{ number_format($pemasukanDelta, 1, ',', '.') }}%
                    </span>
                    <span class="text-slate-500">vs bulan lalu</span>
                @else
                    <span class="text-slate-500">Periode {{ $currentMonthLabel }}</span>
                @endif
            </div>
        </div>

        {{-- KPI 2: Pengeluaran Bulan Ini --}}
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Pengeluaran Bulan Ini</span>
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-rose-50 text-rose-600">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6L9 12.75l4.286-4.286a11.948 11.948 0 014.306 6.43l.776 2.898m0 0l3.182-5.511m-3.182 5.51l-5.511-3.181" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                Rp {{ number_format($pengeluaranBulanIni, 0, ',', '.') }}
            </div>
            <div class="mt-2 flex items-center gap-2 text-xs">
                @if ($pengeluaranDelta !== null)
                    <span class="inline-flex items-center font-medium tabular-nums {{ $pengeluaranDelta <= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $pengeluaranDelta >= 0 ? '+' : '' }}{{ number_format($pengeluaranDelta, 1, ',', '.') }}%
                    </span>
                    <span class="text-slate-500">vs bulan lalu</span>
                @else
                    <span class="text-slate-500">Operasional &amp; bahan baku</span>
                @endif
            </div>
        </div>

        {{-- KPI 3: Laba Bersih --}}
        @php
            $profitMargin = $pemasukanBulanIni > 0 ? round(($labaBersihBulanIni / $pemasukanBulanIni) * 100, 1) : 0;
        @endphp
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Laba Bersih</span>
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg {{ $labaBersihBulanIni >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-semibold tracking-tight tabular-nums {{ $labaBersihBulanIni >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                {{ $labaBersihBulanIni < 0 ? '-Rp ' : 'Rp ' }}{{ number_format(abs($labaBersihBulanIni), 0, ',', '.') }}
            </div>
            <div class="mt-2 flex items-center gap-2 text-xs">
                <span class="font-medium tabular-nums {{ $profitMargin >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                    Margin {{ number_format($profitMargin, 1, ',', '.') }}%
                </span>
                @if ($labaDelta !== null)
                    <span class="text-slate-300">&middot;</span>
                    <span class="text-slate-500 tabular-nums">{{ $labaDelta >= 0 ? '+' : '' }}{{ number_format($labaDelta, 1, ',', '.') }}% MoM</span>
                @endif
            </div>
        </div>

        {{-- KPI 4: Item Stok Menipis --}}
        <div class="bg-white border {{ $lowStockCount > 0 ? 'border-rose-200' : 'border-slate-200' }} rounded-xl p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Stok Menipis</span>
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg {{ $lowStockCount > 0 ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-600' }}">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl font-semibold tracking-tight tabular-nums {{ $lowStockCount > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ $lowStockCount }}
                </span>
                <span class="text-sm text-slate-500">item kritis</span>
            </div>
            <div class="mt-2 text-xs">
                @if ($lowStockCount > 0)
                    <a href="{{ route('inventory.index', ['status' => 'low']) }}" class="font-medium text-rose-600 hover:text-rose-700">
                        Segera lakukan restock &rarr;
                    </a>
                @else
                    <span class="font-medium text-emerald-600">Seluruh stok di atas batas minimum</span>
                @endif
            </div>
        </div>
    </section>

    {{-- Main Charts Section --}}
    <section class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Income vs Expense Bar Chart --}}
        <div class="xl:col-span-6 bg-white border border-slate-200 rounded-xl p-5 sm:p-6 shadow-2xs flex flex-col">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-5">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Pemasukan vs Pengeluaran ({{ $currentYear }})</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Perbandingan arus kas bulanan Januari–Desember</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-xs bg-emerald-600"></span>
                        Pemasukan
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-xs bg-rose-500"></span>
                        Pengeluaran
                    </span>
                </div>
            </div>
            <div class="relative flex-1 min-h-[300px]">
                <canvas id="incomeExpenseChart" aria-label="Grafik Pemasukan vs Pengeluaran Bulanan"></canvas>
            </div>
        </div>

        {{-- Interactive Sales Trend Tabs (Mingguan / Bulanan / Tahunan) + Auto-Insight --}}
        <div class="xl:col-span-6 bg-white border border-slate-200 rounded-xl p-5 sm:p-6 shadow-2xs flex flex-col">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Tren Penjualan &amp; Pola Permintaan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Agregasi MySQL untuk identifikasi periode puncak omzet</p>
                </div>
            </div>

            {{-- Accessible focusgroup Tablist (modern-web-guidance: tabs) --}}
            <div
                id="sales-trend-tablist"
                focusgroup="tablist nomemory"
                aria-label="Periode Tren Penjualan"
                class="analytics-tablist"
            >
                <button
                    type="button"
                    id="tab-mingguan"
                    data-trend-tab="mingguan"
                    aria-selected="true"
                    focusgroupstart
                    class="analytics-tab"
                >
                    Mingguan (Sen–Min)
                </button>
                <button
                    type="button"
                    id="tab-bulanan"
                    data-trend-tab="bulanan"
                    aria-selected="false"
                    class="analytics-tab"
                >
                    Bulanan (Jan–Des)
                </button>
                <button
                    type="button"
                    id="tab-tahunan"
                    data-trend-tab="tahunan"
                    aria-selected="false"
                    class="analytics-tab"
                >
                    Tahunan (YoY)
                </button>
            </div>

            {{-- Panels share one grid cell; styling lives on inner wrapper, never on [role="tabpanel"] --}}
            <div class="analytics-panels flex-1">
                {{-- Panel 1: Mingguan --}}
                <div
                    role="tabpanel"
                    id="panel-mingguan"
                    data-trend-panel="mingguan"
                    aria-labelledby="tab-mingguan"
                    tabindex="0"
                >
                    <div class="pt-4 space-y-4">
                        <div class="relative h-[220px]">
                            <canvas id="weeklyTrendChart" aria-label="Grafik Penjualan Mingguan Senin sampai Minggu"></canvas>
                        </div>
                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-indigo-600">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                                    </svg>
                                    Auto-Insight Mingguan
                                </span>
                                <span class="text-xs font-semibold text-slate-900 tabular-nums">
                                    Puncak: {{ $insights['mingguan']['periode'] }} (Rp {{ number_format($insights['mingguan']['total'], 0, ',', '.') }})
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                {{ $insights['mingguan']['rekomendasi'] }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Panel 2: Bulanan --}}
                <div
                    role="tabpanel"
                    id="panel-bulanan"
                    data-trend-panel="bulanan"
                    aria-labelledby="tab-bulanan"
                    hidden="until-found"
                >
                    <div class="pt-4 space-y-4">
                        <div class="relative h-[220px]">
                            <canvas id="monthlyTrendChart" aria-label="Grafik Penjualan Bulanan Januari sampai Desember"></canvas>
                        </div>
                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-indigo-600">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                                    </svg>
                                    Auto-Insight Bulanan
                                </span>
                                <span class="text-xs font-semibold text-slate-900 tabular-nums">
                                    Puncak: {{ $insights['bulanan']['periode'] }} (Rp {{ number_format($insights['bulanan']['total'], 0, ',', '.') }})
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                {{ $insights['bulanan']['rekomendasi'] }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Panel 3: Tahunan --}}
                <div
                    role="tabpanel"
                    id="panel-tahunan"
                    data-trend-panel="tahunan"
                    aria-labelledby="tab-tahunan"
                    hidden="until-found"
                >
                    <div class="pt-4 space-y-4">
                        <div class="relative h-[220px]">
                            <canvas id="yearlyTrendChart" aria-label="Grafik Perbandingan Penjualan Tahunan"></canvas>
                        </div>
                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-indigo-600">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                                    </svg>
                                    Auto-Insight Tahunan
                                </span>
                                <span class="text-xs font-semibold text-slate-900 tabular-nums">
                                    Tertinggi: {{ $insights['tahunan']['periode'] }} (Rp {{ number_format($insights['tahunan']['total'], 0, ',', '.') }})
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                {{ $insights['tahunan']['rekomendasi'] }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Operational Snapshot Row --}}
    <section class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Stock Status Table --}}
        <div class="xl:col-span-6 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
                <div>
                    <h2 id="stock-snapshot-heading" class="text-sm font-semibold text-slate-900">Posisi Stok Bahan &amp; Tusukan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Monitoring ketersediaan fisik dan batas minimum</p>
                </div>
                <a href="{{ route('inventory.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                    Kelola Stok &rarr;
                </a>
            </div>
            <div tabindex="0" role="region" aria-labelledby="stock-snapshot-heading" class="table-wrapper flex-1">
                <table class="data-table responsive-stack text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left border-b border-slate-200">Item</th>
                            <th scope="col" class="px-4 py-3 text-right border-b border-slate-200">Stok Tersedia</th>
                            <th scope="col" class="px-4 py-3 text-right border-b border-slate-200">Min.</th>
                            <th scope="col" class="px-5 py-3 text-right border-b border-slate-200">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($allInventorySnapshot as $item)
                            <tr class="hover:bg-slate-50/70">
                                <th scope="row" class="px-5 py-3">
                                    <div class="font-medium text-slate-900">{{ $item->nama_item }}</div>
                                    <div class="text-xs text-slate-400 font-mono">{{ $item->kode_item }} &middot; {{ ucfirst($item->kategori) }}</div>
                                </th>
                                <td data-label="Stok Tersedia" class="px-4 py-3 text-right tabular-nums font-semibold {{ $item->isLowStock() ? 'text-rose-600' : 'text-slate-900' }}">
                                    {{ $item->formattedStock() }} <span class="text-xs font-normal text-slate-500">{{ $item->satuan }}</span>
                                </td>
                                <td data-label="Minimum" class="px-4 py-3 text-right tabular-nums text-slate-500">
                                    {{ $item->formattedStock((float) $item->batas_minimum) }}
                                </td>
                                <td data-label="Status" class="px-5 py-3 text-right">
                                    @if ($item->isLowStock())
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                            Stok Menipis
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            Aman
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Recent Sales Table --}}
        <div class="xl:col-span-6 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
                <div>
                    <h2 id="recent-sales-heading" class="text-sm font-semibold text-slate-900">Transaksi Penjualan Terbaru</h2>
                    <p class="text-xs text-slate-500 mt-0.5">6 transaksi terakhir yang tercatat di sistem</p>
                </div>
                <a href="{{ route('sales.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                    Lihat Semua &rarr;
                </a>
            </div>
            <div tabindex="0" role="region" aria-labelledby="recent-sales-heading" class="table-wrapper flex-1">
                <table class="data-table responsive-stack text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left border-b border-slate-200">Invoice</th>
                            <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Tanggal</th>
                            <th scope="col" class="px-4 py-3 text-left border-b border-slate-200">Metode</th>
                            <th scope="col" class="px-5 py-3 text-right border-b border-slate-200">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentSales as $sale)
                            <tr class="hover:bg-slate-50/70">
                                <th scope="row" class="px-5 py-3">
                                    <a href="{{ route('sales.show', $sale) }}" class="font-mono text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                                        {{ $sale->nomor_invoice }}
                                    </a>
                                    <div class="text-xs text-slate-400">{{ $sale->items->sum('qty_terjual') }} item terjual</div>
                                </th>
                                <td data-label="Tanggal" class="px-4 py-3 text-slate-600 tabular-nums">
                                    {{ $sale->tanggal_transaksi->format('d M Y') }}
                                </td>
                                <td data-label="Metode" class="px-4 py-3">
                                    <span class="inline-flex px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                        {{ $sale->metode_pembayaran }}
                                    </span>
                                </td>
                                <td data-label="Total" class="px-5 py-3 text-right font-semibold text-emerald-600 tabular-nums">
                                    Rp {{ number_format($sale->total_pemasukan, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-slate-500 text-sm">
                                    Belum ada transaksi penjualan tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const chartData = @json($chartData);

    const rupiah = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    const compactRupiah = (value) => {
        const num = Number(value || 0);
        if (num >= 1_000_000_000) return 'Rp ' + (num / 1_000_000_000).toFixed(1).replace('.0', '') + 'M';
        if (num >= 1_000_000) return 'Rp ' + (num / 1_000_000).toFixed(1).replace('.0', '') + 'jt';
        if (num >= 1_000) return 'Rp ' + Math.round(num / 1_000) + 'rb';
        return 'Rp ' + num;
    };

    const commonFont = { family: 'Inter, system-ui, sans-serif', size: 11 };

    // 1. Pemasukan vs Pengeluaran Bar Chart
    const ieCanvas = document.getElementById('incomeExpenseChart');
    if (ieCanvas && window.Chart) {
        new window.Chart(ieCanvas, {
            type: 'bar',
            data: {
                labels: chartData.monthLabels,
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: chartData.incomeMonthly,
                        backgroundColor: '#059669',
                        borderRadius: 4,
                        maxBarThickness: 16,
                    },
                    {
                        label: 'Pengeluaran',
                        data: chartData.expenseMonthly,
                        backgroundColor: '#f43f5e',
                        borderRadius: 4,
                        maxBarThickness: 16,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${rupiah(ctx.parsed.y)}`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b', font: commonFont },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        border: { display: false },
                        ticks: {
                            color: '#64748b',
                            font: commonFont,
                            callback: (val) => compactRupiah(val),
                        },
                    },
                },
            },
        });
    }

    // 2. Sales Trend Charts (Mingguan, Bulanan, Tahunan)
    const charts = {};

    const weeklyMax = Math.max(...chartData.weekly.totals, 0);
    const weeklyColors = chartData.weekly.totals.map((v) => (v === weeklyMax && v > 0 ? '#4f46e5' : '#c7d2fe'));

    const initWeeklyChart = () => {
        if (charts.mingguan || !window.Chart) return;
        const ctx = document.getElementById('weeklyTrendChart');
        if (!ctx) return;
        charts.mingguan = new window.Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartData.weekly.labels,
                datasets: [{
                    label: 'Total Penjualan',
                    data: chartData.weekly.totals,
                    backgroundColor: weeklyColors,
                    borderRadius: 6,
                    maxBarThickness: 36,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (c) => `Omzet: ${rupiah(c.parsed.y)}`,
                            afterLabel: (c) => `Transaksi: ${chartData.weekly.counts[c.dataIndex]}x`,
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#64748b', font: commonFont } },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        border: { display: false },
                        ticks: { color: '#64748b', font: commonFont, callback: (v) => compactRupiah(v) },
                    },
                },
            },
        });
    };

    const initMonthlyChart = () => {
        if (charts.bulanan || !window.Chart) return;
        const ctx = document.getElementById('monthlyTrendChart');
        if (!ctx) return;
        charts.bulanan = new window.Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.monthly.labels,
                datasets: [{
                    label: 'Omzet Bulanan',
                    data: chartData.monthly.totals,
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79, 70, 229, 0.10)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3,
                    pointRadius: 3.5,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#4f46e5',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (c) => `Omzet: ${rupiah(c.parsed.y)}`,
                            afterLabel: (c) => `Transaksi: ${chartData.monthly.counts[c.dataIndex]}x`,
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#64748b', font: commonFont } },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        border: { display: false },
                        ticks: { color: '#64748b', font: commonFont, callback: (v) => compactRupiah(v) },
                    },
                },
            },
        });
    };

    const initYearlyChart = () => {
        if (charts.tahunan || !window.Chart) return;
        const ctx = document.getElementById('yearlyTrendChart');
        if (!ctx) return;
        const yearlyMax = Math.max(...chartData.yearly.totals, 0);
        charts.tahunan = new window.Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartData.yearly.labels,
                datasets: [{
                    label: 'Omzet Tahunan',
                    data: chartData.yearly.totals,
                    backgroundColor: chartData.yearly.totals.map((v) => (v === yearlyMax && v > 0 ? '#059669' : '#94a3b8')),
                    borderRadius: 6,
                    maxBarThickness: 56,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (c) => `Omzet: ${rupiah(c.parsed.y)}`,
                            afterLabel: (c) => `Transaksi: ${chartData.yearly.counts[c.dataIndex]}x`,
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#64748b', font: commonFont } },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        border: { display: false },
                        ticks: { color: '#64748b', font: commonFont, callback: (v) => compactRupiah(v) },
                    },
                },
            },
        });
    };

    // Accessible Tabs controller (selection follows focus + beforematch sync)
    const tablist = document.getElementById('sales-trend-tablist');
    const tabs = Array.from(tablist.querySelectorAll('[data-trend-tab]'));
    const panels = Array.from(document.querySelectorAll('[data-trend-panel]'));

    function selectTrendTab(key, scrollTab = true) {
        tabs.forEach((tab) => {
            const isSelected = tab.dataset.trendTab === key;
            tab.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            tab.toggleAttribute('focusgroupstart', isSelected);
            if (isSelected && scrollTab) {
                tab.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            }
        });

        panels.forEach((panel) => {
            const isSelected = panel.dataset.trendPanel === key;
            if (isSelected) {
                panel.removeAttribute('hidden');
                panel.setAttribute('tabindex', '0');
            } else {
                panel.hidden = 'until-found';
                panel.removeAttribute('tabindex');
            }
        });

        if (key === 'mingguan') initWeeklyChart();
        if (key === 'bulanan') initMonthlyChart();
        if (key === 'tahunan') initYearlyChart();

        requestAnimationFrame(() => {
            if (charts[key]) charts[key].resize();
        });
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => selectTrendTab(tab.dataset.trendTab));
        tab.addEventListener('focus', () => selectTrendTab(tab.dataset.trendTab));
    });

    panels.forEach((panel) => {
        panel.addEventListener('beforematch', () => selectTrendTab(panel.dataset.trendPanel, false));
    });

    initWeeklyChart();
});
</script>
@endpush
