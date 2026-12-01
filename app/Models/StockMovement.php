<?php

namespace App\Models;

use App\Models\Concerns\OwnedByUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use OwnedByUser;

    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return ['quantity_change' => 'float', 'stock_after' => 'float', 'unit_cost' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public const LABELS = [
        'initial' => 'Stok awal', 'purchase' => 'Pembelian', 'purchase_cancel' => 'Batal pembelian',
        'sale' => 'Penjualan', 'sale_cancel' => 'Batal penjualan', 'adjustment' => 'Penyesuaian',
        'sale_return' => 'Retur penjualan', 'sale_return_cancel' => 'Batal retur penjualan',
        'purchase_return' => 'Retur pembelian', 'purchase_return_cancel' => 'Batal retur pembelian',
    ];
}
