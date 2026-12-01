<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SaleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Stok Bahan & Tusukan + Riwayat Mutasi Stok
    Route::post('/inventory/{inventory}/adjust-stock', [InventoryItemController::class, 'adjustStock'])
        ->name('inventory.adjust-stock');
    Route::resource('inventory', InventoryItemController::class)->except(['show']);
    Route::get('/stock-logs', [InventoryItemController::class, 'logs'])->name('stock-logs.index');
    Route::delete('/stock-logs/{stockLog}', [InventoryItemController::class, 'destroyLog'])->name('stock-logs.destroy');

    // Produk & Resep Komposisi (BOM)
    Route::resource('products', ProductController::class)->except(['show']);

    // Transaksi Penjualan (Pemasukan) — Append-Only (tidak dapat diubah/dihapus dari web)
    Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show']);

    // Pengeluaran Operasional & Belanja Bahan
    Route::resource('expenses', ExpenseController::class)->except(['show']);

    // Profil Admin (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';