<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with(['compositions.inventoryItem']);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where('nama_produk', 'like', "%{$search}%");
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->string('kategori')->value());
        }

        $products = $query->orderByDesc('is_active')
            ->orderBy('kategori')
            ->orderBy('nama_produk')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        $inventoryItems = InventoryItem::orderBy('kategori')->orderBy('nama_item')->get();

        return view('products.create', compact('inventoryItems'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_produk' => ['required', 'string', 'max:140'],
            'kategori' => ['required', Rule::in(['Paket Sate', 'Satuan', 'Pelengkap'])],
            'harga_jual' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'compositions' => ['required', 'array', 'min:1'],
            'compositions.*.inventory_item_id' => ['required', 'exists:inventory_items,id', 'distinct'],
            'compositions.*.jumlah_pakai' => ['required', 'numeric', 'gt:0'],
        ], [
            'compositions.required' => 'Minimal harus terdapat 1 komponen bahan pemotong stok.',
            'compositions.*.inventory_item_id.distinct' => 'Komponen bahan tidak boleh duplikat dalam satu resep produk.',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $product = Product::create([
                'nama_produk' => $validated['nama_produk'],
                'kategori' => $validated['kategori'],
                'harga_jual' => $validated['harga_jual'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            foreach ($validated['compositions'] as $comp) {
                $product->compositions()->create([
                    'inventory_item_id' => $comp['inventory_item_id'],
                    'jumlah_pakai' => $comp['jumlah_pakai'],
                ]);
            }
        });

        return redirect()->route('products.index')
            ->with('success', "Produk {$validated['nama_produk']} beserta resep komposisinya berhasil disimpan.");
    }

    public function edit(Product $product): View
    {
        $product->load('compositions.inventoryItem');
        $inventoryItems = InventoryItem::orderBy('kategori')->orderBy('nama_item')->get();

        return view('products.edit', compact('product', 'inventoryItems'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'nama_produk' => ['required', 'string', 'max:140'],
            'kategori' => ['required', Rule::in(['Paket Sate', 'Satuan', 'Pelengkap'])],
            'harga_jual' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'compositions' => ['required', 'array', 'min:1'],
            'compositions.*.inventory_item_id' => ['required', 'exists:inventory_items,id', 'distinct'],
            'compositions.*.jumlah_pakai' => ['required', 'numeric', 'gt:0'],
        ], [
            'compositions.required' => 'Minimal harus terdapat 1 komponen bahan pemotong stok.',
            'compositions.*.inventory_item_id.distinct' => 'Komponen bahan tidak boleh duplikat dalam satu resep produk.',
        ]);

        DB::transaction(function () use ($product, $validated, $request) {
            $product->update([
                'nama_produk' => $validated['nama_produk'],
                'kategori' => $validated['kategori'],
                'harga_jual' => $validated['harga_jual'],
                'is_active' => $request->boolean('is_active'),
            ]);

            $product->compositions()->delete();

            foreach ($validated['compositions'] as $comp) {
                $product->compositions()->create([
                    'inventory_item_id' => $comp['inventory_item_id'],
                    'jumlah_pakai' => $comp['jumlah_pakai'],
                ]);
            }
        });

        return redirect()->route('products.index')
            ->with('success', "Produk {$validated['nama_produk']} berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->saleItems()->exists()) {
            return redirect()->route('products.index')
                ->with('error', "Produk {$product->nama_produk} memiliki riwayat transaksi penjualan. Nonaktifkan produk ini daripada menghapusnya.");
        }

        $name = $product->nama_produk;
        $product->delete();

        return redirect()->route('products.index')
            ->with('success', "Produk {$name} berhasil dihapus.");
    }
}
