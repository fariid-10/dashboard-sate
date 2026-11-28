<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'user_id',
        'nama_pengeluaran',
        'kategori',
        'nominal',
        'tanggal_pengeluaran',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'tanggal_pengeluaran' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
