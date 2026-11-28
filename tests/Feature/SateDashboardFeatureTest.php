<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SateDashboardFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@satemasyudi.com')->firstOrFail();
    }

    public function test_guest_is_redirected_from_root_and_protected_pages(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/inventory')->assertRedirect('/login');
        $this->get('/stock-logs')->assertRedirect('/login');
        $this->get('/products')->assertRedirect('/login');
        $this->get('/sales')->assertRedirect('/login');
        $this->get('/expenses')->assertRedirect('/login');
    }

    public function test_authenticated_admin_can_access_all_pages(): void
    {
        $this->actingAs($this->admin);

        $this->get('/dashboard')->assertOk()->assertSee('Pemasukan vs Pengeluaran')->assertSee('Auto-Insight Mingguan');
        $this->get('/inventory')->assertOk()->assertSee('SAT-DGG')->assertSee('Sate Ayam Daging');
        $this->get('/inventory/create')->assertOk();
        $this->get('/stock-logs')->assertOk()->assertSee('Log Mutasi Persediaan');
        $this->get('/products')->assertOk()->assertSee('Paket Sate Campur 10 Tusuk');
        $this->get('/products/create')->assertOk();
        $this->get('/sales')->assertOk();
        $this->get('/sales/create')->assertOk();
        $this->get('/expenses')->assertOk();
        $this->get('/expenses/create')->assertOk();
    }

    public function test_quick_stock_production_adds_stock_and_records_log(): void
    {
        $this->actingAs($this->admin);

        $daging = InventoryItem::where('kode_item', 'SAT-DGG')->firstOrFail();
        $initialStock = (float) $daging->stok_tersedia;

        $this->post(route('inventory.adjust-stock', $daging), [
            'jenis_mutasi' => 'produksi_dapur',
            'jumlah' => 2000,
            'keterangan' => 'Produksi tusukan tambahan',
        ])->assertRedirect(route('inventory.index'));

        $daging->refresh();
        $this->assertEquals($initialStock + 2000.0, (float) $daging->stok_tersedia);

        $this->assertDatabaseHas('stock_logs', [
            'inventory_item_id' => $daging->id,
            'jenis_mutasi' => 'produksi_dapur',
            'keterangan' => 'Produksi tusukan tambahan',
        ]);
    }

    public function test_sale_transaction_deducts_bom_stock_atomically_and_blocks_insufficient_stock(): void
    {
        $this->actingAs($this->admin);

        $paket = Product::where('nama_produk', 'Paket Sate Campur 10 Tusuk')->firstOrFail();
        $daging = InventoryItem::where('kode_item', 'SAT-DGG')->firstOrFail();
        $kulit = InventoryItem::where('kode_item', 'SAT-KLT')->firstOrFail();
        $bumbu = InventoryItem::where('kode_item', 'BMB-KCG')->firstOrFail();
        $gula = InventoryItem::where('kode_item', 'GUL-KLP')->firstOrFail();
        $besek = InventoryItem::where('kode_item', 'KMS-BSK')->firstOrFail();

        // 1. Selling 10 Paket Sate Campur 10 Tusuk should deduct exact BOM quantities
        $response = $this->post(route('sales.store'), [
            'tanggal_transaksi' => now()->toDateString(),
            'metode_pembayaran' => 'QRIS',
            'catatan' => 'Pesanan uji transaksi',
            'items' => [
                ['product_id' => $paket->id, 'qty_terjual' => 10],
            ],
        ]);

        $sale = Sale::latest('id')->firstOrFail();
        $response->assertRedirect(route('sales.show', $sale));
        $this->assertEquals(10 * $paket->harga_jual, $sale->total_pemasukan);

        $this->assertEquals(2930.0, (float) $daging->fresh()->stok_tersedia);
        $this->assertEquals(1470.0, (float) $kulit->fresh()->stok_tersedia);
        $this->assertEquals(24.4, (float) $bumbu->fresh()->stok_tersedia);
        $this->assertEquals(14.85, (float) $gula->fresh()->stok_tersedia);
        $this->assertEquals(490.0, (float) $besek->fresh()->stok_tersedia);

        $this->assertEquals(5, StockLog::where('keterangan', 'like', "%{$sale->nomor_invoice}%")->count());

        // 1b. Selling individual skewers Sate Ayam Daging deducts meat, bumbu, and gula kelapa (resep sate), without deducting packaging (besek)
        $sateDagingItem = Product::where('nama_produk', 'Sate Ayam Daging (Per Tusuk)')->firstOrFail();
        $this->post(route('sales.store'), [
            'tanggal_transaksi' => now()->toDateString(),
            'metode_pembayaran' => 'Tunai',
            'items' => [
                ['product_id' => $sateDagingItem->id, 'qty_terjual' => 10],
            ],
        ])->assertRedirect();

        $this->assertEquals(2920.0, (float) $daging->fresh()->stok_tersedia);
        $this->assertEquals(24.34, round((float) $bumbu->fresh()->stok_tersedia, 3));
        $this->assertEquals(14.835, round((float) $gula->fresh()->stok_tersedia, 3));
        $this->assertEquals(490.0, (float) $besek->fresh()->stok_tersedia); // Kemasan besek tidak berkurang

        // 2. Attempting to sell 1000 packets (requires 7000 daging > 2920 available) must fail & keep stock untouched
        $this->post(route('sales.store'), [
            'tanggal_transaksi' => now()->toDateString(),
            'metode_pembayaran' => 'Tunai',
            'items' => [
                ['product_id' => $paket->id, 'qty_terjual' => 1000],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertEquals(2920.0, (float) $daging->fresh()->stok_tersedia);
        $this->assertEquals(490.0, (float) $besek->fresh()->stok_tersedia);

        // 3. Sales cannot be edited or deleted via web routes (only via DB)
        $this->get("/sales/{$sale->id}/edit")->assertNotFound();
        $this->put("/sales/{$sale->id}", ['metode_pembayaran' => 'Tunai'])->assertStatus(405);
        $this->delete("/sales/{$sale->id}")->assertStatus(405);
        $this->assertDatabaseHas('sales', ['id' => $sale->id]);

        $this->get(route('sales.index'))
            ->assertOk()
            ->assertSee('Terkunci (Permanen)')
            ->assertDontSee('data-confirm-delete-url');

        $this->get(route('sales.show', $sale))
            ->assertOk()
            ->assertDontSee('Edit Info');
    }

    public function test_expense_crud_workflow(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('expenses.store'), [
            'nama_pengeluaran' => 'Belanja Arang Batok Uji',
            'kategori' => 'Operasional',
            'nominal' => 250000,
            'tanggal_pengeluaran' => now()->toDateString(),
            'keterangan' => 'Uji CRUD pengeluaran',
        ])->assertRedirect(route('expenses.index'));

        $expense = Expense::where('nama_pengeluaran', 'Belanja Arang Batok Uji')->firstOrFail();

        $this->put(route('expenses.update', $expense), [
            'nama_pengeluaran' => 'Belanja Arang Batok Revisi',
            'kategori' => 'Operasional',
            'nominal' => 300000,
            'tanggal_pengeluaran' => now()->toDateString(),
            'keterangan' => 'Nominal diperbarui',
        ])->assertRedirect(route('expenses.index'));

        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'nama_pengeluaran' => 'Belanja Arang Batok Revisi',
            'nominal' => 300000,
        ]);

        $this->delete(route('expenses.destroy', $expense))->assertRedirect(route('expenses.index'));
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }
}
