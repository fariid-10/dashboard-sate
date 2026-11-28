Buatkan aplikasi web full-stack CRUD Dashboard Manajemen Stok & Analitik Penjualan untuk "Sate Ayam Ponorogo Mas Yudi" menggunakan Laravel 12, MySQL, Laravel Breeze (Blade), Tailwind CSS, dan Chart.js.

Eksekusi seluruh langkah berikut secara berurutan di terminal dan workspace hingga aplikasi siap dijalankan:

1. **Setup Proyek & Lokasi Kerja (Hindari System32)**:
   - Pastikan terminal berada di direktori kerja user (misalnya `cd $HOME\Documents` atau folder web server lokal seperti Laragon/XAMPP), JANGAN jalankan di `C:\WINDOWS\System32`.
   - Instal spesifik Laravel 12: `composer create-project laravel/laravel:^12.0 dashboard-sate-mas-yudi` lalu masuk ke direktori proyek (`cd dashboard-sate-mas-yudi`).

2. **Konfigurasi Database MySQL**:
   - Ubah konfigurasi `.env` agar menggunakan **MySQL**:
     - `DB_CONNECTION=mysql`
     - `DB_HOST=127.0.0.1`
     - `DB_PORT=3306`
     - `DB_DATABASE=db_sate_mas_yudi`
     - `DB_USERNAME=root`
     - `DB_PASSWORD=`
   - Buat database `db_sate_mas_yudi` secara otomatis via CLI MySQL (`mysql -u root -e "CREATE DATABASE IF NOT EXISTS db_sate_mas_yudi;"`) sebelum menjalankan migrasi.

3. **Sistem Autentikasi Login (`Laravel Breeze`)**:
   - Instal Laravel Breeze dengan stack Blade:
     `composer require laravel/breeze --dev`
     `php artisan breeze:install blade`
   - Buat `AdminSeeder` untuk akun admin default: email `admin@satemasyudi.com` dan password `password123`.
   - Proteksi seluruh halaman dashboard, stok, produk, penjualan, pengeluaran, riwayat mutasi stok, dan log penghapusan menggunakan middleware `auth`, lalu arahkan `/` langsung ke `/dashboard`.

4. **Arsitektur Database MySQL (Migrations & Models — 7 Tabel Relasi + SoftDeletes)**:
   Buat migration, model, serta relasi Eloquent untuk 7 tabel berikut:
   - **`inventory_items` (Stok Fisik Bahan & Tusukan)**:
     - `id`, `kode_item` (string, unique), `nama_item` (string), `kategori` (enum: `tusukan`, `bumbu`, `kemasan`), `satuan` (enum: `tusuk`, `kg`, `pcs`), `stok_tersedia` (`decimal(12, 3)` agar dapat menampung ribuan tusuk sekaligus pecahan kg/gram), `batas_minimum` (`decimal(12, 3)`), `harga_modal_per_satuan` (integer, default 0), `deleted_at` (`softDeletes`), `deleted_by` (nullable foreignId -> `users`), `delete_reason` (string, nullable), `timestamps`.
   - **`products` (Daftar Produk / Menu yang Dijual)**:
     - `id`, `nama_produk` (string), `kategori` (enum: `Paket Sate`, `Satuan`, `Pelengkap`), `harga_jual` (integer), `is_active` (boolean, default true), `deleted_at` (`softDeletes`), `deleted_by` (nullable foreignId -> `users`), `delete_reason` (string, nullable), `timestamps`.
   - **`product_compositions` (Resep / Bill of Materials Pemotong Stok)**:
     - `id`, `product_id` (foreignId constrained ke `products` onDelete cascade), `inventory_item_id` (foreignId constrained ke `inventory_items` onDelete cascade), `jumlah_pakai` (`decimal(10, 3)`), `timestamps`.
   - **`sales` (Header Transaksi Penjualan / Pemasukan)**:
     - `id`, `user_id` (foreignId constrained ke `users`), `nomor_invoice` (string, unique), `tanggal_transaksi` (date), `total_pemasukan` (integer), `metode_pembayaran` (enum: `Tunai`, `QRIS`, `Transfer`), `catatan` (string, nullable), `deleted_at` (`softDeletes`), `deleted_by` (nullable foreignId -> `users`), `delete_reason` (string, nullable), `timestamps`.
   - **`sale_items` (Detail Item Produk Terjual)**:
     - `id`, `sale_id` (foreignId constrained ke `sales` onDelete cascade), `product_id` (foreignId constrained ke `products`), `qty_terjual` (integer), `harga_satuan` (integer), `subtotal` (integer), `timestamps`.
   - **`expenses` (Pengeluaran Operasional & Belanja Bahan)**:
     - `id`, `user_id` (foreignId constrained ke `users`), `nama_pengeluaran` (string), `kategori` (enum: `Bahan Baku`, `Operasional`, `Perlengkapan`, `Lainnya`), `nominal` (integer), `tanggal_pengeluaran` (date), `keterangan` (text, nullable), `deleted_at` (`softDeletes`), `deleted_by` (nullable foreignId -> `users`), `delete_reason` (string, nullable), `timestamps`.
   - **`stock_logs` (Kartu Stok / Audit Trail Mutasi — Permanen / Read-Only)**:
     - `id`, `inventory_item_id` (foreignId constrained ke `inventory_items` onDelete cascade), `user_id` (foreignId constrained ke `users`), `jenis_mutasi` (enum: `masuk`, `keluar_penjualan`, `produksi_dapur`, `penyesuaian`, `rusak_basi`), `jumlah` (`decimal(12, 3)`), `keterangan` (string, nullable), `timestamps`.
   - Pasang trait `Illuminate\Database\Eloquent\SoftDeletes` pada model `Sale`, `Expense`, `InventoryItem`, dan `Product`.

5. **Seeder Data Awal & Dummy Analitik (`DatabaseSeeder`)**:
   - Isi `inventory_items` dengan 6 item utama sesuai satuan spesifik:
     1. `SAT-DGG` | Sate Ayam Daging | kategori: `tusukan` | satuan: `tusuk` | stok: `3000.000` | batas_minimum: `300.000`
     2. `SAT-KLT` | Sate Ayam Kulit | kategori: `tusukan` | satuan: `tusuk` | stok: `1500.000` | batas_minimum: `200.000`
     3. `BMB-KCG` | Bumbu Kacang | kategori: `bumbu` | satuan: `kg` | stok: `25.000` | batas_minimum: `5.000`
     4. `GUL-KLP` | Gula Kelapa | kategori: `bumbu` | satuan: `kg` | stok: `15.000` | batas_minimum: `3.000`
     5. `BMB-MRN` | Bumbu Marinasi | kategori: `bumbu` | satuan: `pcs` | stok: `50.000` | batas_minimum: `10.000`
     6. `KMS-BSK` | Bungkus Besek | kategori: `kemasan` | satuan: `pcs` | stok: `500.000` | batas_minimum: `50.000`
   - Isi contoh `products` dan `product_compositions`:
     - *Paket Sate Campur 10 Tusuk* -> memotong `7.000` tusuk Sate Ayam Daging, `3.000` tusuk Sate Ayam Kulit, `0.060` kg Bumbu Kacang, `0.015` kg Gula Kelapa, dan `1.000` pcs Bungkus Besek (kemasan).
      - *Sate Ayam Daging (Per Tusuk)* -> memotong `1.000` tusuk Sate Ayam Daging, `0.006` kg Bumbu Kacang, dan `0.0015` kg Gula Kelapa (masuk ke dalam resep sate, bukan dalam kemasan).
      - *Sate Ayam Kulit (Per Tusuk)* -> memotong `1.000` tusuk Sate Ayam Kulit, `0.006` kg Bumbu Kacang, dan `0.0015` kg Gula Kelapa (masuk ke dalam resep sate, bukan dalam kemasan).
   - Generate data transaksi dummy `sales`, `sale_items`, dan `expenses` selama 12 bulan terakhir hingga hari ini agar grafik analitik mingguan, bulanan, dan tahunan langsung menampilkan pola data.

6. **Logika Bisnis, Keamanan Penghapusan Berlapis (Double Verification), & CRUD Lengkap**:
   - **CRUD Stok Bahan & Tusukan (`InventoryItemController`)**: Kelola daftar stok fisik, tombol cepat **Input Stok Masuk / Produksi Dapur / Penyesuaian** (misalnya menambah `+2000` tusuk sate daging atau koreksi stok dan mencatatnya ke `stock_logs`), serta badge merah peringatan jika `stok_tersedia <= batas_minimum`. Cegah penghapusan jika item stok masih terhubung pada `product_compositions`.
   - **Kunci Riwayat Mutasi Stok (`StockLogController`)**: Halaman daftar `stock_logs` bersifat **Read-Only** (tanpa tombol Edit maupun Hapus, serta tanpa route `update`/`destroy`) agar jejak audit stok permanen dan tidak bisa dimanipulasi.
   - **CRUD Produk & Resep Komposisi (`ProductController`)**: Kelola menu jual beserta daftar komponen pemotong stok (`product_compositions`).
   - **CRUD Transaksi Penjualan (`SaleController`)**: Bungkus dengan `DB::transaction()`. Saat transaksi baru disimpan, validasi kecukupan stok seluruh komponen bahan; jika mencukupi, kurangi otomatis `stok_tersedia` di `inventory_items` berdasarkan `jumlah_pakai * qty_terjual` dan simpan log ke `stock_logs`.
   - **CRUD Pengeluaran (`ExpenseController`)**: Tambah, edit, hapus, dan filter pengeluaran operasional & bahan baku.
   - **Keamanan Modal Penghapusan (*Type-to-Confirm* + Audit Reason)**:
     - Pada setiap modal hapus (`sales`, `expenses`, `inventory_items`, `products`), wajibkan admin mengisi **Alasan Penghapusan** (`delete_reason`, minimal 5 karakter) DAN mengetik teks konfirmasi spesifik (`confirm_text`: mengetik **Nomor Invoice** untuk menghapus penjualan, **Kode Item** untuk stok bahan, atau kata `HAPUS` untuk pengeluaran/produk).
     - Tombol **"Konfirmasi Hapus"** harus `disabled` secara default dan hanya aktif secara real-time (via Alpine.js / Vanilla JS) jika teks konfirmasi persis cocok dan alasan sudah diisi.
     - Di backend (`destroy`), validasi `confirm_text` dan `delete_reason`, simpan `deleted_by = auth()->id()` dan `delete_reason`, lalu jalankan Soft Delete (`$model->delete()`). Khusus pembatalan transaksi penjualan, kembalikan stok bahan ke `inventory_items` dalam `DB::transaction()` dan catat ke `stock_logs` dengan keterangan `"Pembatalan Invoice [nomor_invoice]: [delete_reason]"`.
   - **Halaman Log Penghapusan (`/audit-deletes`)**: Tambahkan menu di sidebar bagian bawah yang menampilkan data yang di-soft-delete (`onlyTrashed()`) beserta informasi Waktu Dihapus, Dihapus Oleh, dan Alasan Penghapusan.

7. **Dashboard Utama & Grafik Analitik MySQL (Chart.js)**:
   - Gunakan query agregasi MySQL (`DATE_FORMAT`, `YEAR`, `MONTH`, `DAYOFWEEK`) pada `DashboardController`:
   - **Kartu KPI**: Total Pemasukan Bulan Ini, Total Pengeluaran Bulan Ini, Laba Bersih, dan Jumlah Item dengan Stok Menipis.
   - **Grafik Pemasukan vs Pengeluaran**: Bar chart perbandingan bulanan tahun berjalan.
   - **Grafik Tren Penjualan (Mingguan, Bulanan, & Tahunan)**:
     - Sediakan tab interaktif:
       1. **Mingguan**: Agregasi penjualan per hari (Senin–Minggu) untuk mengetahui hari paling ramai.
       2. **Bulanan**: Agregasi penjualan per bulan (Januari–Desember).
       3. **Tahunan**: Perbandingan total penjualan antar tahun.
     - Tampilkan kartu *Auto-Insight* di bawah grafik yang menunjukkan periode puncak penjualan tertinggi (hari/bulan dengan omzet tertinggi) sebagai acuan penambahan stok tusuk sate.

8. **Desain Antarmuka (UI/UX Modern SaaS Analytics)**:
   - Gunakan desain dashboard analitik modern yang bersih, minimalis, dan fokus pada pembacaan data (seperti gaya Stripe / Linear) — hindari tema visual kuliner.
   - Palet warna: Background `slate-50`, kartu konten `white` dengan border `slate-200`, sidebar navigasi gelap `slate-900` dengan state aktif `indigo-600`, serta warna semantik `emerald-600` (pemasukan/profit) dan `rose-600` (pengeluaran/stok kritis). Gunakan class `tabular-nums` pada seluruh tabel angka dan nominal rupiah.

9. **Finalisasi & Verifikasi**:
   - Jalankan `npm install && npm run build`, kemudian `php artisan migrate:fresh --seed`.
   - Verifikasi tidak ada error pada koneksi MySQL, migration, controller, maupun view Blade, lalu jalankan `php artisan serve` dan tampilkan detail kredensial login admin di akhir ringkasan.