<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    protected $fillable = [
        'kode_item',
        'nama_item',
        'kategori',
        'satuan',
        'stok_tersedia',
        'batas_minimum',
        'harga_modal_per_satuan',
    ];

    protected function casts(): array
    {
        return [
            'stok_tersedia' => 'decimal:4',
            'batas_minimum' => 'decimal:4',
            'harga_modal_per_satuan' => 'integer',
        ];
    }

    public function compositions(): HasMany
    {
        return $this->hasMany(ProductComposition::class);
    }

    public function stockLogs(): HasMany
    {
        return $this->hasMany(StockLog::class);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stok_tersedia', '<=', 'batas_minimum');
    }

    public function isLowStock(): bool
    {
        return (float) $this->stok_tersedia <= (float) $this->batas_minimum;
    }

    public function formattedStock(?float $value = null): string
    {
        $number = $value ?? (float) $this->stok_tersedia;
        if ($this->satuan === 'kg') {
            return number_format($number, 3, ',', '.');
        }

        return fmod($number, 1.0) === 0.0
            ? number_format($number, 0, ',', '.')
            : number_format($number, 3, ',', '.');
    }
}
