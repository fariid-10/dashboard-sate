<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductComposition;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminSeeder::class);

        $admin = User::where('email', 'admin@satemasyudi.com')->firstOrFail();

        // 1. Seed 6 primary inventory items with exact required specifications
        $itemsData = [
            [
                'kode_item' => 'SAT-DGG',
                'nama_item' => 'Sate Ayam Daging',
                'kategori' => 'tusukan',
                'satuan' => 'tusuk',
                'stok_tersedia' => 3000.000,
                'batas_minimum' => 300.000,
                'harga_modal_per_satuan' => 1500,
            ],
            [
                'kode_item' => 'SAT-KLT',
                'nama_item' => 'Sate Ayam Kulit',
                'kategori' => 'tusukan',
                'satuan' => 'tusuk',
                'stok_tersedia' => 1500.000,
                'batas_minimum' => 200.000,
                'harga_modal_per_satuan' => 1100,
            ],
            [
                'kode_item' => 'BMB-KCG',
                'nama_item' => 'Bumbu Kacang',
                'kategori' => 'bumbu',
                'satuan' => 'kg',
                'stok_tersedia' => 25.000,
                'batas_minimum' => 5.000,
                'harga_modal_per_satuan' => 32000,
            ],
            [
                'kode_item' => 'GUL-KLP',
                'nama_item' => 'Gula Kelapa',
                'kategori' => 'bumbu',
                'satuan' => 'kg',
                'stok_tersedia' => 15.000,
                'batas_minimum' => 3.000,
                'harga_modal_per_satuan' => 24000,
            ],
            [
                'kode_item' => 'BMB-MRN',
                'nama_item' => 'Bumbu Marinasi',
                'kategori' => 'bumbu',
                'satuan' => 'pcs',
                'stok_tersedia' => 50.000,
                'batas_minimum' => 10.000,
                'harga_modal_per_satuan' => 15000,
            ],
            [
                'kode_item' => 'KMS-BSK',
                'nama_item' => 'Bungkus Besek',
                'kategori' => 'kemasan',
                'satuan' => 'pcs',
                'stok_tersedia' => 500.000,
                'batas_minimum' => 50.000,
                'harga_modal_per_satuan' => 2500,
            ],
        ];

        $inventory = [];
        foreach ($itemsData as $data) {
            $item = InventoryItem::create($data);
            $inventory[$item->kode_item] = $item;

            StockLog::create([
                'inventory_item_id' => $item->id,
                'user_id' => $admin->id,
                'jenis_mutasi' => $item->kategori === 'tusukan' ? 'produksi_dapur' : 'masuk',
                'jumlah' => $item->stok_tersedia,
                'keterangan' => 'Stok awal & produksi dapur operasional',
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ]);
        }

        // 2. Seed products and Bill of Materials (product_compositions)
        $paketCampur = Product::create([
            'nama_produk' => 'Paket Sate Campur 10 Tusuk',
            'kategori' => 'Paket Sate',
            'harga_jual' => 28000,
            'is_active' => true,
        ]);
        $paketDaging = Product::create([
            'nama_produk' => 'Paket Sate Full Daging 10 Tusuk',
            'kategori' => 'Paket Sate',
            'harga_jual' => 32000,
            'is_active' => true,
        ]);
        $sateDaging = Product::create([
            'nama_produk' => 'Sate Ayam Daging (Per Tusuk)',
            'kategori' => 'Satuan',
            'harga_jual' => 3000,
            'is_active' => true,
        ]);
        $sateKulit = Product::create([
            'nama_produk' => 'Sate Ayam Kulit (Per Tusuk)',
            'kategori' => 'Satuan',
            'harga_jual' => 2500,
            'is_active' => true,
        ]);
        $bumbuEkstra = Product::create([
            'nama_produk' => 'Ekstra Bumbu Kacang',
            'kategori' => 'Pelengkap',
            'harga_jual' => 5000,
            'is_active' => true,
        ]);

        $compositions = [
            // Paket Sate Campur 10 Tusuk
            [$paketCampur->id, $inventory['SAT-DGG']->id, 7.000],
            [$paketCampur->id, $inventory['SAT-KLT']->id, 3.000],
            [$paketCampur->id, $inventory['BMB-KCG']->id, 0.060],
            [$paketCampur->id, $inventory['GUL-KLP']->id, 0.015],
            [$paketCampur->id, $inventory['KMS-BSK']->id, 1.000],

            // Paket Sate Full Daging 10 Tusuk
            [$paketDaging->id, $inventory['SAT-DGG']->id, 10.000],
            [$paketDaging->id, $inventory['BMB-KCG']->id, 0.060],
            [$paketDaging->id, $inventory['GUL-KLP']->id, 0.015],
            [$paketDaging->id, $inventory['KMS-BSK']->id, 1.000],

            // Sate Ayam Daging (Per Tusuk)
            [$sateDaging->id, $inventory['SAT-DGG']->id, 1.000],
            [$sateDaging->id, $inventory['BMB-KCG']->id, 0.006],
            [$sateDaging->id, $inventory['GUL-KLP']->id, 0.0015],

            // Sate Ayam Kulit (Per Tusuk)
            [$sateKulit->id, $inventory['SAT-KLT']->id, 1.000],
            [$sateKulit->id, $inventory['BMB-KCG']->id, 0.006],
            [$sateKulit->id, $inventory['GUL-KLP']->id, 0.0015],

            // Ekstra Bumbu Kacang
            [$bumbuEkstra->id, $inventory['BMB-KCG']->id, 0.050],
            [$bumbuEkstra->id, $inventory['GUL-KLP']->id, 0.010],
        ];

        foreach ($compositions as [$productId, $itemId, $qty]) {
            ProductComposition::create([
                'product_id' => $productId,
                'inventory_item_id' => $itemId,
                'jumlah_pakai' => $qty,
            ]);
        }

        // 3. Generate deterministic dummy sales, sale_items, and expenses across the last 14 months
        //    so weekly (Mon-Sun), monthly (Jan-Dec), and yearly (multi-year) charts look realistic and rich.
        mt_srand(20261117);

        $today = Carbon::today();
        $startDate = $today->copy()->subMonths(14)->startOfMonth();
        $methods = ['Tunai', 'QRIS', 'Transfer'];
        $productsPool = [$paketCampur, $paketDaging, $sateDaging, $sateKulit, $bumbuEkstra];

        $invoiceCounter = 1;
        $cursor = $startDate->copy();

        $saleRows = [];
        $saleItemSpecs = [];

        while ($cursor->lte($today)) {
            $dayOfWeek = $cursor->dayOfWeekIso; // 1=Mon .. 7=Sun
            // Peak demand on Friday(5), Saturday(6), Sunday(7)
            $dayMultiplier = match ($dayOfWeek) {
                6 => 1.85, // Saturday peak
                7 => 1.65, // Sunday busy
                5 => 1.35, // Friday evening rush
                1 => 0.85,
                default => 1.0,
            };

            // Mild seasonal & growth factor by month/year
            $monthMultiplier = match ($cursor->month) {
                12, 6, 7 => 1.20,
                4, 5, 11 => 1.12,
                2 => 0.90,
                default => 1.0,
            };
            $yearGrowth = $cursor->year === $today->year ? 1.12 : 1.0;

            // Create 1 to 3 sales summary records per day
            $txCount = $dayOfWeek >= 5 ? mt_rand(2, 3) : mt_rand(1, 2);

            for ($t = 0; $t < $txCount; $t++) {
                $invoiceNo = sprintf('INV-%s-%04d', $cursor->format('Ymd'), $invoiceCounter++);
                $method = $methods[mt_rand(0, 2)];

                $itemsForSale = [];
                $totalPemasukan = 0;

                // Always include Paket Sate Campur or Full Daging
                $paketQty = (int) max(2, round(mt_rand(6, 15) * $dayMultiplier * $monthMultiplier * $yearGrowth));
                $chosenPaket = mt_rand(0, 10) < 7 ? $paketCampur : $paketDaging;
                $sub = $paketQty * $chosenPaket->harga_jual;
                $itemsForSale[] = [
                    'product_id' => $chosenPaket->id,
                    'qty_terjual' => $paketQty,
                    'harga_satuan' => $chosenPaket->harga_jual,
                    'subtotal' => $sub,
                ];
                $totalPemasukan += $sub;

                // Frequently include individual skewers
                if (mt_rand(0, 10) < 8) {
                    $qtyDaging = (int) max(5, round(mt_rand(10, 35) * $dayMultiplier));
                    $subDaging = $qtyDaging * $sateDaging->harga_jual;
                    $itemsForSale[] = [
                        'product_id' => $sateDaging->id,
                        'qty_terjual' => $qtyDaging,
                        'harga_satuan' => $sateDaging->harga_jual,
                        'subtotal' => $subDaging,
                    ];
                    $totalPemasukan += $subDaging;
                }

                if (mt_rand(0, 10) < 6) {
                    $qtyKulit = (int) max(5, round(mt_rand(8, 25) * $dayMultiplier));
                    $subKulit = $qtyKulit * $sateKulit->harga_jual;
                    $itemsForSale[] = [
                        'product_id' => $sateKulit->id,
                        'qty_terjual' => $qtyKulit,
                        'harga_satuan' => $sateKulit->harga_jual,
                        'subtotal' => $subKulit,
                    ];
                    $totalPemasukan += $subKulit;
                }

                if (mt_rand(0, 10) < 4) {
                    $qtyBumbu = mt_rand(2, 8);
                    $subBumbu = $qtyBumbu * $bumbuEkstra->harga_jual;
                    $itemsForSale[] = [
                        'product_id' => $bumbuEkstra->id,
                        'qty_terjual' => $qtyBumbu,
                        'harga_satuan' => $bumbuEkstra->harga_jual,
                        'subtotal' => $subBumbu,
                    ];
                    $totalPemasukan += $subBumbu;
                }

                $timestamp = $cursor->copy()->setTime(mt_rand(11, 21), mt_rand(0, 59), 0);

                $saleRows[] = [
                    'user_id' => $admin->id,
                    'nomor_invoice' => $invoiceNo,
                    'tanggal_transaksi' => $cursor->toDateString(),
                    'total_pemasukan' => $totalPemasukan,
                    'metode_pembayaran' => $method,
                    'catatan' => $t === 0 ? 'Penjualan shift siang' : 'Penjualan shift malam',
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
                $saleItemSpecs[$invoiceNo] = [
                    'items' => $itemsForSale,
                    'timestamp' => $timestamp,
                ];
            }

            $cursor->addDay();
        }

        DB::transaction(function () use ($saleRows, $saleItemSpecs) {
            foreach (array_chunk($saleRows, 200) as $chunk) {
                Sale::insert($chunk);
            }

            $invoiceMap = Sale::pluck('id', 'nomor_invoice');
            $allSaleItems = [];

            foreach ($saleItemSpecs as $invoiceNo => $spec) {
                $saleId = $invoiceMap[$invoiceNo];
                foreach ($spec['items'] as $item) {
                    $allSaleItems[] = [
                        'sale_id' => $saleId,
                        'product_id' => $item['product_id'],
                        'qty_terjual' => $item['qty_terjual'],
                        'harga_satuan' => $item['harga_satuan'],
                        'subtotal' => $item['subtotal'],
                        'created_at' => $spec['timestamp'],
                        'updated_at' => $spec['timestamp'],
                    ];
                }
            }

            foreach (array_chunk($allSaleItems, 500) as $chunk) {
                SaleItem::insert($chunk);
            }
        });

        // 4. Seed realistic operational & raw-material expenses across the same 14-month window
        $expenseTemplates = [
            ['Belanja Daging Ayam Fillet & Kulit', 'Bahan Baku', 1850000, 2600000],
            ['Belanja Kacang Tanah & Gula Kelapa', 'Bahan Baku', 650000, 1150000],
            ['Belanja Arang Batok & Gas LPG', 'Operasional', 420000, 680000],
            ['Restock Bungkus Besek & Tusuk Bambu', 'Perlengkapan', 350000, 580000],
            ['Listrik, Air & Kebersihan Outlet', 'Operasional', 550000, 750000],
            ['Upah Harian & Lembur Dapur', 'Operasional', 1200000, 1800000],
            ['Biaya Perawatan Alat Panggang', 'Lainnya', 150000, 350000],
        ];

        $expenseRows = [];
        $monthCursor = $startDate->copy()->startOfMonth();

        while ($monthCursor->lte($today)) {
            $daysInMonth = $monthCursor->isSameMonth($today) ? $today->day : $monthCursor->daysInMonth;

            // Weekly raw material purchases (4 times per month or up to today)
            for ($w = 0; $w < 4; $w++) {
                $day = min($daysInMonth, 2 + ($w * 7));
                $expDate = $monthCursor->copy()->day($day);
                if ($expDate->gt($today)) {
                    break;
                }

                $tpl = $expenseTemplates[0];
                $expenseRows[] = [
                    'user_id' => $admin->id,
                    'nama_pengeluaran' => $tpl[0] . ' (Pekan ' . ($w + 1) . ')',
                    'kategori' => $tpl[1],
                    'nominal' => (int) (round(mt_rand($tpl[2], $tpl[3]) / 10000) * 10000),
                    'tanggal_pengeluaran' => $expDate->toDateString(),
                    'keterangan' => 'Pengadaan rutin bahan baku utama sate ayam Ponorogo',
                    'created_at' => $expDate->copy()->setTime(9, 30),
                    'updated_at' => $expDate->copy()->setTime(9, 30),
                ];

                if ($w % 2 === 0) {
                    $tpl2 = $expenseTemplates[1];
                    $expenseRows[] = [
                        'user_id' => $admin->id,
                        'nama_pengeluaran' => $tpl2[0],
                        'kategori' => $tpl2[1],
                        'nominal' => (int) (round(mt_rand($tpl2[2], $tpl2[3]) / 10000) * 10000),
                        'tanggal_pengeluaran' => $expDate->toDateString(),
                        'keterangan' => 'Stok bumbu kacang & gula kelapa dapur',
                        'created_at' => $expDate->copy()->setTime(10, 15),
                        'updated_at' => $expDate->copy()->setTime(10, 15),
                    ];
                }
            }

            // Monthly fixed & equipment expenses
            foreach ([2, 3, 4, 5, 6] as $idx) {
                $tpl = $expenseTemplates[$idx];
                $day = min($daysInMonth, mt_rand(3, max(3, $daysInMonth)));
                $expDate = $monthCursor->copy()->day($day);
                if ($expDate->gt($today)) {
                    continue;
                }

                $expenseRows[] = [
                    'user_id' => $admin->id,
                    'nama_pengeluaran' => $tpl[0],
                    'kategori' => $tpl[1],
                    'nominal' => (int) (round(mt_rand($tpl[2], $tpl[3]) / 10000) * 10000),
                    'tanggal_pengeluaran' => $expDate->toDateString(),
                    'keterangan' => 'Biaya operasional bulanan outlet',
                    'created_at' => $expDate->copy()->setTime(14, 0),
                    'updated_at' => $expDate->copy()->setTime(14, 0),
                ];
            }

            $monthCursor->addMonth();
        }

        foreach (array_chunk($expenseRows, 200) as $chunk) {
            Expense::insert($chunk);
        }

        // 5. Add a few realistic recent stock logs (restock & wastage examples)
        $recentLogs = [
            [$inventory['SAT-DGG']->id, 'produksi_dapur', 2000.000, 'Produksi tusukan pagi untuk persiapan akhir pekan', now()->subHours(18)],
            [$inventory['SAT-KLT']->id, 'produksi_dapur', 800.000, 'Produksi sate kulit tambahan shift siang', now()->subHours(16)],
            [$inventory['BMB-KCG']->id, 'masuk', 10.000, 'Penggilingan batch bumbu kacang segar', now()->subHours(12)],
            [$inventory['SAT-KLT']->id, 'rusak_basi', 15.000, 'Sortir tusukan rusak saat proses pembakaran', now()->subHours(5)],
        ];

        foreach ($recentLogs as [$itemId, $type, $qty, $note, $ts]) {
            StockLog::create([
                'inventory_item_id' => $itemId,
                'user_id' => $admin->id,
                'jenis_mutasi' => $type,
                'jumlah' => $qty,
                'keterangan' => $note,
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);
        }
    }
}
