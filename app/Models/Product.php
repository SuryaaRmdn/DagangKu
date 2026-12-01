<?php

namespace App\Models;

use App\Models\Concerns\OwnedByUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use OwnedByUser;

    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'selling_price' => 'float',
            'average_cost' => 'float',
            'stock' => 'float',
            'min_stock' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getStockStatusAttribute(): string
    {
        if ($this->stock <= 0) return 'habis';
        if ($this->stock <= $this->min_stock) return 'menipis';
        return 'aman';
    }

    public function getStockValueAttribute(): float
    {
        return round($this->stock * $this->average_cost, 2);
    }
}
