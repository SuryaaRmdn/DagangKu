<?php

namespace App\Models;

use App\Models\Concerns\OwnedByUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    use OwnedByUser;

    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'date' => 'date', 'due_date' => 'date', 'total' => 'float', 'paid_amount' => 'float',
            'cancelled_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function supplierRecord(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function payablePayments(): HasMany
    {
        return $this->hasMany(PayablePayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ProductReturn::class);
    }

    public function isCredit(): bool
    {
        return $this->payment_type === 'utang';
    }

    public function paymentsTotal(): float
    {
        if (array_key_exists('payments_sum', $this->attributes)) {
            return (float) $this->attributes['payments_sum'];
        }
        return (float) $this->payablePayments()->where('payable_payments.status', 'completed')->sum('amount');
    }

    public function offsetTotal(): float
    {
        if (array_key_exists('offset_sum', $this->attributes)) {
            return (float) $this->attributes['offset_sum'];
        }
        return (float) $this->returns()->where('product_returns.status', 'completed')->sum('offset_amount');
    }

    /** Sisa utang ke pemasok. */
    public function outstanding(): float
    {
        if (! $this->isCredit() || $this->status !== 'completed') {
            return 0.0;
        }
        return max(0.0, round($this->total - $this->paid_amount - $this->paymentsTotal() - $this->offsetTotal(), 2));
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null && $this->outstanding() > 0 && $this->due_date->lt(now()->startOfDay());
    }
}
