<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $now = Carbon::now();
        $currentYear = (int) $request->integer('year', $now->year);
        $currentMonth = $now->month;

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $monthSql = $isSqlite ? "CAST(strftime('%m', tanggal_transaksi) AS INTEGER)" : "MONTH(tanggal_transaksi)";
        $expenseMonthSql = $isSqlite ? "CAST(strftime('%m', tanggal_pengeluaran) AS INTEGER)" : "MONTH(tanggal_pengeluaran)";
        $dowSql = $isSqlite ? "CAST(strftime('%w', tanggal_transaksi) AS INTEGER)" : "DAYOFWEEK(tanggal_transaksi)";
        $yearSql = $isSqlite ? "CAST(strftime('%Y', tanggal_transaksi) AS INTEGER)" : "YEAR(tanggal_transaksi)";

        $prevMonthDate = $now->copy()->subMonth();

        // KPI Cards (current month)
        $pemasukanBulanIni = (int) Sale::whereYear('tanggal_transaksi', $now->year)
            ->whereMonth('tanggal_transaksi', $currentMonth)
            ->sum('total_pemasukan');

        $pengeluaranBulanIni = (int) Expense::whereYear('tanggal_pengeluaran', $now->year)
            ->whereMonth('tanggal_pengeluaran', $currentMonth)
            ->sum('nominal');

        $labaBersihBulanIni = $pemasukanBulanIni - $pengeluaranBulanIni;

        // Previous month KPIs for delta comparison
        $pemasukanBulanLalu = (int) Sale::whereYear('tanggal_transaksi', $prevMonthDate->year)
            ->whereMonth('tanggal_transaksi', $prevMonthDate->month)
            ->sum('total_pemasukan');

        $pengeluaranBulanLalu = (int) Expense::whereYear('tanggal_pengeluaran', $prevMonthDate->year)
            ->whereMonth('tanggal_pengeluaran', $prevMonthDate->month)
            ->sum('nominal');

        $labaBersihBulanLalu = $pemasukanBulanLalu - $pengeluaranBulanLalu;

        $pemasukanDelta = $pemasukanBulanLalu > 0
            ? round((($pemasukanBulanIni - $pemasukanBulanLalu) / $pemasukanBulanLalu) * 100, 1)
            : null;
        $pengeluaranDelta = $pengeluaranBulanLalu > 0
            ? round((($pengeluaranBulanIni - $pengeluaranBulanLalu) / $pengeluaranBulanLalu) * 100, 1)
            : null;
        $labaDelta = $labaBersihBulanLalu !== 0
            ? round((($labaBersihBulanIni - $labaBersihBulanLalu) / abs($labaBersihBulanLalu)) * 100, 1)
            : null;

        // Low stock items
        $lowStockItems = InventoryItem::lowStock()
            ->orderByRaw('(stok_tersedia / NULLIF(batas_minimum, 0)) ASC')
            ->get();
        $lowStockCount = $lowStockItems->count();

        // Available years for filter
        $availableYears = Sale::selectRaw("DISTINCT {$yearSql} as tahun")
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($y) => (int) $y)
            ->values();

        if ($availableYears->isEmpty()) {
            $availableYears = collect([$now->year]);
        }

        // 1. Income vs Expense Bar Chart (Monthly comparison for selected year)
        $monthlySalesRaw = Sale::selectRaw("{$monthSql} as bulan, SUM(total_pemasukan) as total, COUNT(*) as transaksi")
            ->whereYear('tanggal_transaksi', $currentYear)
            ->groupBy(DB::raw($monthSql))
            ->get()
            ->keyBy('bulan');

        $monthlyExpensesRaw = Expense::selectRaw("{$expenseMonthSql} as bulan, SUM(nominal) as total")
            ->whereYear('tanggal_pengeluaran', $currentYear)
            ->groupBy(DB::raw($expenseMonthSql))
            ->get()
            ->keyBy('bulan');

        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthFullNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        $incomeMonthlySeries = [];
        $expenseMonthlySeries = [];
        $monthlyTransactionCounts = [];

        for ($m = 1; $m <= 12; $m++) {
            $incomeMonthlySeries[] = (int) ($monthlySalesRaw[$m]->total ?? 0);
            $expenseMonthlySeries[] = (int) ($monthlyExpensesRaw[$m]->total ?? 0);
            $monthlyTransactionCounts[] = (int) ($monthlySalesRaw[$m]->transaksi ?? 0);
        }

        // 2. Weekly Sales Aggregation by Day of Week
        $weeklyRaw = Sale::selectRaw("{$dowSql} as dow, SUM(total_pemasukan) as total, COUNT(*) as transaksi")
            ->whereYear('tanggal_transaksi', $currentYear)
            ->groupBy(DB::raw($dowSql))
            ->get()
            ->keyBy('dow');

        // Ordered Monday -> Sunday
        $dayOrder = $isSqlite ? [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            0 => 'Minggu',
        ] : [
            2 => 'Senin',
            3 => 'Selasa',
            4 => 'Rabu',
            5 => 'Kamis',
            6 => 'Jumat',
            7 => 'Sabtu',
            1 => 'Minggu',
        ];

        $weeklyLabels = [];
        $weeklyTotals = [];
        $weeklyCounts = [];
        foreach ($dayOrder as $dow => $label) {
            $weeklyLabels[] = $label;
            $weeklyTotals[] = (int) ($weeklyRaw[$dow]->total ?? 0);
            $weeklyCounts[] = (int) ($weeklyRaw[$dow]->transaksi ?? 0);
        }

        // 3. Monthly Trend for selected year (Jan-Dec)
        $monthlyTrendTotals = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyTrendTotals[] = (int) ($monthlySalesRaw[$m]->total ?? 0);
        }

        // 4. Yearly Sales Comparison
        $yearlyRaw = Sale::selectRaw("{$yearSql} as tahun, SUM(total_pemasukan) as total, COUNT(*) as transaksi")
            ->groupBy(DB::raw($yearSql))
            ->orderBy('tahun')
            ->get();

        $yearlyLabels = $yearlyRaw->pluck('tahun')->map(fn ($y) => (string) $y)->values()->all();
        $yearlyTotals = $yearlyRaw->pluck('total')->map(fn ($t) => (int) $t)->values()->all();
        $yearlyCounts = $yearlyRaw->pluck('transaksi')->map(fn ($c) => (int) $c)->values()->all();

        // Auto-Insights Calculation
        $peakWeeklyVal = ! empty($weeklyTotals) ? max($weeklyTotals) : 0;
        $peakWeeklyIdx = $peakWeeklyVal > 0 ? array_search($peakWeeklyVal, $weeklyTotals, true) : null;
        $avgWeeklyVal = count(array_filter($weeklyTotals)) > 0
            ? (int) round(array_sum($weeklyTotals) / count(array_filter($weeklyTotals)))
            : 0;
        $weeklyUplift = ($avgWeeklyVal > 0 && $peakWeeklyVal > 0)
            ? round((($peakWeeklyVal - $avgWeeklyVal) / $avgWeeklyVal) * 100, 1)
            : 0;

        $peakMonthlyVal = ! empty($monthlyTrendTotals) ? max($monthlyTrendTotals) : 0;
        $peakMonthlyIdx = $peakMonthlyVal > 0 ? array_search($peakMonthlyVal, $monthlyTrendTotals, true) : null;
        $activeMonths = array_filter($monthlyTrendTotals);
        $avgMonthlyVal = count($activeMonths) > 0
            ? (int) round(array_sum($activeMonths) / count($activeMonths))
            : 0;
        $monthlyUplift = ($avgMonthlyVal > 0 && $peakMonthlyVal > 0)
            ? round((($peakMonthlyVal - $avgMonthlyVal) / $avgMonthlyVal) * 100, 1)
            : 0;

        $peakYearlyVal = ! empty($yearlyTotals) ? max($yearlyTotals) : 0;
        $peakYearlyIdx = $peakYearlyVal > 0 ? array_search($peakYearlyVal, $yearlyTotals, true) : null;

        $insights = [
            'mingguan' => [
                'periode' => $peakWeeklyIdx !== null ? $weeklyLabels[$peakWeeklyIdx] : 'Belum ada data',
                'total' => $peakWeeklyVal,
                'transaksi' => $peakWeeklyIdx !== null ? $weeklyCounts[$peakWeeklyIdx] : 0,
                'uplift' => $weeklyUplift,
                'rekomendasi' => $peakWeeklyIdx !== null
                    ? "Hari {$weeklyLabels[$peakWeeklyIdx]} mencatat puncak omzet tertinggi (+{$weeklyUplift}% di atas rata-rata harian). Disarankan menambah stok produksi Sate Ayam Daging & Kulit 1 hari sebelumnya."
                    : 'Belum tersedia data transaksi untuk periode ini.',
            ],
            'bulanan' => [
                'periode' => $peakMonthlyIdx !== null ? "{$monthFullNames[$peakMonthlyIdx]} {$currentYear}" : 'Belum ada data',
                'total' => $peakMonthlyVal,
                'transaksi' => $peakMonthlyIdx !== null ? $monthlyTransactionCounts[$peakMonthlyIdx] : 0,
                'uplift' => $monthlyUplift,
                'rekomendasi' => $peakMonthlyIdx !== null
                    ? "Bulan {$monthFullNames[$peakMonthlyIdx]} {$currentYear} adalah puncak penjualan tertinggi (+{$monthlyUplift}% dari rata-rata bulanan). Pastikan pasokan bahan baku utama & bungkus besek ditingkatkan menjelang periode ini."
                    : 'Belum tersedia data transaksi bulanan untuk tahun ini.',
            ],
            'tahunan' => [
                'periode' => $peakYearlyIdx !== null ? "Tahun {$yearlyLabels[$peakYearlyIdx]}" : 'Belum ada data',
                'total' => $peakYearlyVal,
                'transaksi' => $peakYearlyIdx !== null ? $yearlyCounts[$peakYearlyIdx] : 0,
                'uplift' => null,
                'rekomendasi' => $peakYearlyIdx !== null
                    ? "Tahun {$yearlyLabels[$peakYearlyIdx]} membukukan akumulasi omzet terbesar sebesar Rp " . number_format($peakYearlyVal, 0, ',', '.') . " dari " . number_format($yearlyCounts[$peakYearlyIdx], 0, ',', '.') . " transaksi. Gunakan rasio pertumbuhan ini untuk proyeksi kapasitas dapur."
                    : 'Belum tersedia data perbandingan tahunan.',
            ],
        ];

        // Operational Today Snapshot
        $todayDate = $now->toDateString();
        $todayIncome = (int) Sale::whereDate('tanggal_transaksi', $todayDate)->sum('total_pemasukan');
        $todayTxCount = (int) Sale::whereDate('tanggal_transaksi', $todayDate)->count();
        $todaySkewersSold = (int) DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereDate('sales.tanggal_transaksi', $todayDate)
            ->sum('sale_items.qty_terjual');

        // Payment Methods Breakdown (Current Month)
        $paymentMethodsRaw = Sale::whereYear('tanggal_transaksi', $now->year)
            ->whereMonth('tanggal_transaksi', $currentMonth)
            ->selectRaw('metode_pembayaran, SUM(total_pemasukan) as total, COUNT(*) as transaksi')
            ->groupBy('metode_pembayaran')
            ->get();

        $paymentBreakdown = [];
        $totalPaymentSum = $paymentMethodsRaw->sum('total') ?: 1;
        foreach (['Tunai', 'QRIS', 'Transfer'] as $method) {
            $row = $paymentMethodsRaw->firstWhere('metode_pembayaran', $method);
            $total = (int) ($row->total ?? 0);
            $count = (int) ($row->transaksi ?? 0);
            $percent = round(($total / $totalPaymentSum) * 100, 1);
            $paymentBreakdown[$method] = [
                'total' => $total,
                'transaksi' => $count,
                'persentase' => $percent,
            ];
        }

        // Top Selling Products this Month
        $topProducts = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->whereYear('sales.tanggal_transaksi', $now->year)
            ->whereMonth('sales.tanggal_transaksi', $currentMonth)
            ->select('products.nama_produk', 'products.kategori', DB::raw('SUM(sale_items.qty_terjual) as total_qty'), DB::raw('SUM(sale_items.subtotal) as total_omzet'))
            ->groupBy('products.id', 'products.nama_produk', 'products.kategori')
            ->orderByDesc('total_qty')
            ->limit(4)
            ->get();

        // Core Skewer Items for Quick Kitchen Monitor
        $skewerItems = InventoryItem::whereIn('kode_item', ['SAT-DGG', 'SAT-KLT', 'BMB-KCG', 'KMS-BSK'])
            ->get()
            ->keyBy('kode_item');

        $recentSales = Sale::with(['user', 'items.product'])
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $allInventorySnapshot = InventoryItem::orderByRaw('CASE WHEN stok_tersedia <= batas_minimum THEN 0 ELSE 1 END')
            ->orderBy('kategori')
            ->orderBy('nama_item')
            ->get();

        return view('dashboard', [
            'currentYear' => $currentYear,
            'availableYears' => $availableYears,
            'currentMonthLabel' => $monthFullNames[$currentMonth - 1] . ' ' . $now->year,
            'pemasukanBulanIni' => $pemasukanBulanIni,
            'pengeluaranBulanIni' => $pengeluaranBulanIni,
            'labaBersihBulanIni' => $labaBersihBulanIni,
            'pemasukanDelta' => $pemasukanDelta,
            'pengeluaranDelta' => $pengeluaranDelta,
            'labaDelta' => $labaDelta,
            'lowStockCount' => $lowStockCount,
            'lowStockItems' => $lowStockItems,
            'todayIncome' => $todayIncome,
            'todayTxCount' => $todayTxCount,
            'todaySkewersSold' => $todaySkewersSold,
            'paymentBreakdown' => $paymentBreakdown,
            'topProducts' => $topProducts,
            'skewerItems' => $skewerItems,
            'recentSales' => $recentSales,
            'allInventorySnapshot' => $allInventorySnapshot,
            'chartData' => [
                'monthLabels' => $monthNames,
                'incomeMonthly' => $incomeMonthlySeries,
                'expenseMonthly' => $expenseMonthlySeries,
                'weekly' => [
                    'labels' => $weeklyLabels,
                    'totals' => $weeklyTotals,
                    'counts' => $weeklyCounts,
                ],
                'monthly' => [
                    'labels' => $monthNames,
                    'totals' => $monthlyTrendTotals,
                    'counts' => $monthlyTransactionCounts,
                ],
                'yearly' => [
                    'labels' => $yearlyLabels,
                    'totals' => $yearlyTotals,
                    'counts' => $yearlyCounts,
                ],
            ],
            'insights' => $insights,
        ]);
    }
}
