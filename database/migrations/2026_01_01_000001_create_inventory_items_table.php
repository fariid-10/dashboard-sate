<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('kode_item')->unique();
            $table->string('nama_item');
            $table->enum('kategori', ['tusukan', 'bumbu', 'kemasan']);
            $table->enum('satuan', ['tusuk', 'kg', 'pcs']);
            $table->decimal('stok_tersedia', 12, 4)->default(0);
            $table->decimal('batas_minimum', 12, 4)->default(0);
            $table->integer('harga_modal_per_satuan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
