<?php

namespace App\Models;

use App\Models\Concerns\OwnedByUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductReturn extends Model
{
    use OwnedByUser;

    protected $guarded = ['id', 'user_id'];

    public const REASONS = [
        'rusak' => 'Barang rusak', 'salah_barang' => 'Salah barang', 'kedaluwarsa' => 'Kedaluwarsa',
        'tidak_sesuai' => 'Tidak sesuai pesanan', 'lainnya' => 'Lainnya',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date', 'total' => 'float', 'offset_amount' => 'float', 'refund_amount' => 'float',
            'cancelled_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductReturnItem::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }
}
