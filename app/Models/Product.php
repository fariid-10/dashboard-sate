<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'nama_produk',
        'kategori',
        'harga_jual',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'harga_jual' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function compositions(): HasMany
    {
        return $this->hasMany(ProductComposition::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}
