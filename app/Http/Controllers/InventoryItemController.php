<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\StockLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryItemController extends Controller
{
    public function index(Request $request): View
    {
        $query = InventoryItem::query();

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search) {
                $q->where('kode_item', 'like', "%{$search}%")
                    ->orWhere('nama_item', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->string('kategori')->value());
        }

        if ($request->string('status')->value() === 'low') {
            $query->lowStock();
        }

        $items = $query->orderByRaw('CASE WHEN stok_tersedia <= batas_minimum THEN 0 ELSE 1 END')
            ->orderBy('kategori')
            ->orderBy('nama_item')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total_items' => InventoryItem::count(),
            'low_stock_count' => InventoryItem::lowStock()->count(),
            'total_tusukan' => (float) InventoryItem::where('satuan', 'tusuk')->sum('stok_tersedia'),
            'estimasi_nilai' => (int) InventoryItem::selectRaw('SUM(stok_tersedia * harga_modal_per_satuan) as total')->value('total'),
        ];

        return view('inventory.index', compact('items', 'summary'));
    }

    public function create(): View
    {
        return view('inventory.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_item' => ['required', 'string', 'max:32', 'unique:inventory_items,kode_item'],
            'nama_item' => ['required', 'string', 'max:120'],
            'kategori' => ['required', Rule::in(['tusukan', 'bumbu', 'kemasan'])],
            'satuan' => ['required', Rule::in(['tusuk', 'kg', 'pcs'])],
            'stok_tersedia' => ['required', 'numeric', 'min:0'],
            'batas_minimum' => ['required', 'numeric', 'min:0'],
            'harga_modal_per_satuan' => ['required', 'integer', 'min:0'],
        ]);

        $validated['kode_item'] = strtoupper(trim($validated['kode_item']));

        DB::transaction(function () use ($validated) {
            $item = InventoryItem::create($validated);

            if ((float) $item->stok_tersedia > 0) {
                StockLog::create([
                    'inventory_item_id' => $item->id,
                    'user_id' => Auth::id(),
                    'jenis_mutasi' => $item->kategori === 'tusukan' ? 'produksi_dapur' : 'masuk',
                    'jumlah' => $item->stok_tersedia,
                    'keterangan' => 'Input stok awal item baru',
                ]);
            }
        });

        return redirect()->route('inventory.index')
            ->with('success', "Item stok {$validated['nama_item']} berhasil ditambahkan.");
    }

    public function edit(InventoryItem $inventory): View
    {
        return view('inventory.edit', ['item' => $inventory]);
    }

    public function update(Request $request, InventoryItem $inventory): RedirectResponse
    {
        $validated = $request->validate([
            'kode_item' => ['required', 'string', 'max:32', Rule::unique('inventory_items', 'kode_item')->ignore($inventory->id)],
            'nama_item' => ['required', 'string', 'max:120'],
            'kategori' => ['required', Rule::in(['tusukan', 'bumbu', 'kemasan'])],
            'satuan' => ['required', Rule::in(['tusuk', 'kg', 'pcs'])],
            'stok_tersedia' => ['required', 'numeric', 'min:0'],
            'batas_minimum' => ['required', 'numeric', 'min:0'],
            'harga_modal_per_satuan' => ['required', 'integer', 'min:0'],
        ]);

        $validated['kode_item'] = strtoupper(trim($validated['kode_item']));

        DB::transaction(function () use ($inventory, $validated) {
            $locked = InventoryItem::lockForUpdate()->findOrFail($inventory->id);
            $oldStock = (float) $locked->stok_tersedia;
            $newStock = (float) $validated['stok_tersedia'];
            $diff = round($newStock - $oldStock, 3);

            $locked->update($validated);

            if (abs($diff) >= 0.001) {
                StockLog::create([
                    'inventory_item_id' => $locked->id,
                    'user_id' => Auth::id(),
                    'jenis_mutasi' => $diff > 0 ? 'masuk' : 'rusak_basi',
                    'jumlah' => abs($diff),
                    'keterangan' => 'Penyesuaian manual stok melalui halaman edit item',
                ]);
            }
        });

        return redirect()->route('inventory.index')
            ->with('success', "Data item {$validated['nama_item']} berhasil diperbarui.");
    }

    public function destroy(InventoryItem $inventory): RedirectResponse
    {
        if ($inventory->compositions()->exists()) {
            return redirect()->route('inventory.index')
                ->with('error', "Item {$inventory->nama_item} masih digunakan dalam resep produk. Hapus dari komposisi produk terlebih dahulu.");
        }

        $name = $inventory->nama_item;
        $inventory->delete();

        return redirect()->route('inventory.index')
            ->with('success', "Item stok {$name} berhasil dihapus.");
    }

    public function adjustStock(Request $request, InventoryItem $inventory): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_mutasi' => ['required', Rule::in(['masuk', 'produksi_dapur', 'rusak_basi'])],
            'jumlah' => ['required', 'numeric', 'gt:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($inventory, $validated) {
            $locked = InventoryItem::lockForUpdate()->findOrFail($inventory->id);
            $qty = round((float) $validated['jumlah'], 3);
            $current = (float) $locked->stok_tersedia;

            if ($validated['jenis_mutasi'] === 'rusak_basi') {
                if ($current < $qty) {
                    throw ValidationException::withMessages([
                        'jumlah' => "Stok {$locked->nama_item} saat ini ({$locked->formattedStock()} {$locked->satuan}) tidak mencukupi untuk dikurangi sebesar {$qty} {$locked->satuan}.",
                    ]);
                }
                $locked->stok_tersedia = round($current - $qty, 3);
            } else {
                $locked->stok_tersedia = round($current + $qty, 3);
            }

            $locked->save();

            $defaultNote = match ($validated['jenis_mutasi']) {
                'produksi_dapur' => 'Input hasil produksi dapur',
                'masuk' => 'Restock / pembelian bahan masuk',
                'rusak_basi' => 'Pencatatan stok rusak / basi',
            };

            StockLog::create([
                'inventory_item_id' => $locked->id,
                'user_id' => Auth::id(),
                'jenis_mutasi' => $validated['jenis_mutasi'],
                'jumlah' => $qty,
                'keterangan' => $validated['keterangan'] ?: $defaultNote,
            ]);
        });

        $label = match ($validated['jenis_mutasi']) {
            'produksi_dapur' => 'Produksi dapur',
            'masuk' => 'Stok masuk',
            'rusak_basi' => 'Pengurangan rusak/basi',
        };

        return redirect()->route('inventory.index')
            ->with('success', "{$label} untuk {$inventory->nama_item} berhasil dicatat dan kartu stok diperbarui.");
    }

    public function logs(Request $request): View
    {
        $query = StockLog::with(['inventoryItem', 'user']);

        if ($request->filled('inventory_item_id')) {
            $query->where('inventory_item_id', $request->integer('inventory_item_id'));
        }

        if ($request->filled('jenis_mutasi')) {
            $query->where('jenis_mutasi', $request->string('jenis_mutasi')->value());
        }

        if ($request->filled('dari')) {
            $query->whereDate('created_at', '>=', $request->string('dari')->value());
        }

        if ($request->filled('sampai')) {
            $query->whereDate('created_at', '<=', $request->string('sampai')->value());
        }

        $logs = $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $inventoryItems = InventoryItem::orderBy('nama_item')->get();

        return view('inventory.logs', compact('logs', 'inventoryItems'));
    }

    public function destroyLog(StockLog $stockLog): RedirectResponse
    {
        if ($stockLog->jenis_mutasi === 'keluar_penjualan') {
            return redirect()->route('stock-logs.index')
                ->with('error', 'Log keluar dari transaksi penjualan tidak dapat dihapus langsung.');
        }

        DB::transaction(function () use ($stockLog) {
            $item = InventoryItem::lockForUpdate()->find($stockLog->inventory_item_id);

            if ($item) {
                $qty = (float) $stockLog->jumlah;
                $current = (float) $item->stok_tersedia;

                if (in_array($stockLog->jenis_mutasi, ['masuk', 'produksi_dapur'], true)) {
                    $item->stok_tersedia = max(0, round($current - $qty, 3));
                } elseif ($stockLog->jenis_mutasi === 'rusak_basi') {
                    $item->stok_tersedia = round($current + $qty, 3);
                }

                $item->save();
            }

            $stockLog->delete();
        });

        return redirect()->route('stock-logs.index')
            ->with('success', 'Catatan mutasi stok berhasil dihapus dan stok tersedia telah disesuaikan kembali.');
    }
}