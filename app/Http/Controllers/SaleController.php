<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockLog;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $query = Sale::with(['user', 'items.product']);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search) {
                $q->where('nomor_invoice', 'like', "%{$search}%")
                    ->orWhere('catatan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('metode_pembayaran')) {
            $query->where('metode_pembayaran', $request->string('metode_pembayaran')->value());
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal_transaksi', '>=', $request->string('dari')->value());
        }

        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_transaksi', '<=', $request->string('sampai')->value());
        }

        $totalFilteredRevenue = (int) (clone $query)->sum('total_pemasukan');
        $totalFilteredCount = (clone $query)->count();

        $sales = $query->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('sales.index', compact('sales', 'totalFilteredRevenue', 'totalFilteredCount'));
    }

    public function create(): View
    {
        $products = Product::with('compositions.inventoryItem')
            ->where('is_active', true)
            ->orderBy('kategori')
            ->orderBy('nama_produk')
            ->get();

        return view('sales.create', compact('products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal_transaksi' => ['required', 'date'],
            'metode_pembayaran' => ['required', Rule::in(['Tunai', 'QRIS', 'Transfer'])],
            'catatan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty_terjual' => ['required', 'integer', 'min:1'],
        ], [
            'items.required' => 'Tambahkan minimal 1 item produk terjual.',
        ]);

        // Aggregate duplicate product IDs in case user adds same product twice
        $groupedQuantities = [];
        foreach ($validated['items'] as $row) {
            $pid = (int) $row['product_id'];
            $groupedQuantities[$pid] = ($groupedQuantities[$pid] ?? 0) + (int) $row['qty_terjual'];
        }

        $sale = DB::transaction(function () use ($validated, $groupedQuantities) {
            $products = Product::with('compositions')
                ->whereIn('id', array_keys($groupedQuantities))
                ->get()
                ->keyBy('id');

            // Calculate total required stock per inventory item across the entire sale
            $requiredByInventory = [];
            $lineItemsData = [];
            $totalPemasukan = 0;

            foreach ($groupedQuantities as $productId => $qty) {
                $product = $products[$productId];
                $subtotal = $product->harga_jual * $qty;
                $totalPemasukan += $subtotal;

                $lineItemsData[] = [
                    'product_id' => $product->id,
                    'qty_terjual' => $qty,
                    'harga_satuan' => $product->harga_jual,
                    'subtotal' => $subtotal,
                ];

                foreach ($product->compositions as $composition) {
                    $invId = $composition->inventory_item_id;
                    $needed = round((float) $composition->jumlah_pakai * $qty, 4);
                    $requiredByInventory[$invId] = round(($requiredByInventory[$invId] ?? 0.0) + $needed, 4);
                }
            }

            // Lock involved inventory rows & validate sufficient stock for ALL ingredients
            $lockedItems = InventoryItem::whereIn('id', array_keys($requiredByInventory))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $shortages = [];
            foreach ($requiredByInventory as $invId => $needed) {
                $invItem = $lockedItems[$invId] ?? null;
                if (! $invItem) {
                    $shortages[] = "Komponen stok ID #{$invId} tidak ditemukan.";
                    continue;
                }

                $available = (float) $invItem->stok_tersedia;
                if ($available < $needed) {
                    $shortages[] = "{$invItem->nama_item} membutuhkan {$invItem->formattedStock($needed)} {$invItem->satuan}, namun stok tersedia hanya {$invItem->formattedStock($available)} {$invItem->satuan}.";
                }
            }

            if (! empty($shortages)) {
                throw ValidationException::withMessages([
                    'items' => 'Transaksi dibatalkan karena stok bahan tidak mencukupi: ' . implode(' ', $shortages),
                ]);
            }

            // Generate unique invoice number
            $datePart = Carbon::parse($validated['tanggal_transaksi'])->format('Ymd');
            $prefix = "INV-{$datePart}-";
            $lastInvoice = Sale::where('nomor_invoice', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('nomor_invoice')
                ->value('nomor_invoice');

            $nextSeq = $lastInvoice ? ((int) substr($lastInvoice, -4)) + 1 : 1;
            $invoiceNumber = sprintf('%s%04d', $prefix, $nextSeq);

            $sale = Sale::create([
                'user_id' => Auth::id(),
                'nomor_invoice' => $invoiceNumber,
                'tanggal_transaksi' => $validated['tanggal_transaksi'],
                'total_pemasukan' => $totalPemasukan,
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'catatan' => $validated['catatan'] ?? null,
            ]);

            foreach ($lineItemsData as $line) {
                $sale->items()->create($line);
            }

            // Deduct inventory and write audit stock logs
            foreach ($requiredByInventory as $invId => $needed) {
                $invItem = $lockedItems[$invId];
                $invItem->stok_tersedia = round((float) $invItem->stok_tersedia - $needed, 3);
                $invItem->save();

                StockLog::create([
                    'inventory_item_id' => $invItem->id,
                    'user_id' => Auth::id(),
                    'jenis_mutasi' => 'keluar_penjualan',
                    'jumlah' => $needed,
                    'keterangan' => "Potong otomatis penjualan {$sale->nomor_invoice}",
                ]);
            }

            return $sale;
        });

        return redirect()->route('sales.show', $sale)
            ->with('success', "Transaksi {$sale->nomor_invoice} berhasil disimpan dan stok bahan otomatis terpotong.");
    }

    public function show(Sale $sale): View
    {
        $sale->load(['user', 'items.product.compositions.inventoryItem']);

        return view('sales.show', compact('sale'));
    }
}
