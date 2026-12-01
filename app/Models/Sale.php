<?php

namespace App\Models;

use App\Models\Concerns\OwnedByUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use OwnedByUser;

    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'date' => 'date', 'due_date' => 'date', 'subtotal' => 'float', 'discount' => 'float', 'total' => 'float',
            'paid' => 'float', 'change_amount' => 'float', 'cancelled_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function receivablePayments(): HasMany
    {
        return $this->hasMany(ReceivablePayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ProductReturn::class);
    }

    public function isCredit(): bool
    {
        return $this->payment_method === 'piutang';
    }

    /** Total pembayaran piutang yang sudah diterima (tidak termasuk uang muka). */
    public function paymentsTotal(): float
    {
        if (array_key_exists('payments_sum', $this->attributes)) {
            return (float) $this->attributes['payments_sum'];
        }
        return (float) $this->receivablePayments()->where('receivable_payments.status', 'completed')->sum('amount');
    }

    /** Total retur yang memotong piutang. */
    public function offsetTotal(): float
    {
        if (array_key_exists('offset_sum', $this->attributes)) {
            return (float) $this->attributes['offset_sum'];
        }
        return (float) $this->returns()->where('product_returns.status', 'completed')->sum('offset_amount');
    }

    /** Sisa piutang yang belum dibayar pelanggan. */
    public function outstanding(): float
    {
        if (! $this->isCredit() || $this->status !== 'completed') {
            return 0.0;
        }
        return max(0.0, round($this->total - $this->paid - $this->paymentsTotal() - $this->offsetTotal(), 2));
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null && $this->outstanding() > 0 && $this->due_date->lt(now()->startOfDay());
    }
}
