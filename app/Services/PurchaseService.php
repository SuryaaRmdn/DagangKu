<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    /** Simpan pembelian: stok bertambah, biaya rata-rata tertimbang bergerak diperbarui. */
    public static function create(array $data): Purchase
    {
        return DB::transaction(function () use ($data) {
            $supplierId = $data['supplier_id'] ?? null;
            $supplierName = $data['supplier'] ?? null;
            if ($supplierId) {
                $record = Supplier::find($supplierId);
                if (! $record) {
                    throw ValidationException::withMessages(['supplier_id' => 'Pemasok tidak ditemukan.']);
                }
                $supplierName = $record->name;
            }
            $type = ($data['payment_type'] ?? 'tunai') === 'utang' ? 'utang' : 'tunai';
            if ($type === 'utang' && ! $supplierId && ! $supplierName) {
                throw ValidationException::withMessages(['supplier_id' => 'Pilih pemasok untuk pembelian yang diutang.']);
            }

            $purchase = Purchase::create([
                'date' => $data['date'],
                'supplier_id' => $supplierId,
                'supplier' => $supplierName,
                'reference_no' => $data['reference_no'] ?? null,
                'note' => $data['note'] ?? null,
                'payment_type' => $type,
                'due_date' => $type === 'utang' ? ($data['due_date'] ?? null) : null,
                'paid_amount' => 0,
                'total' => 0,
                'status' => 'completed',
            ]);

            $total = 0;
            foreach ($data['items'] as $row) {
                $product = Product::lockForUpdate()->find($row['product_id']);
                if (! $product) {
                    throw ValidationException::withMessages(['items' => 'Produk tidak ditemukan.']);
                }

                $qty = round((float) $row['quantity'], 2);
                $cost = round((float) $row['unit_cost'], 2);
                $line = round($qty * $cost, 2);
                $disc = min(round((float) ($row['discount'] ?? 0), 2), $line);
                $sub = round($line - $disc, 2);

                $purchase->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'discount' => $disc,
                    'subtotal' => $sub,
                ]);

                // rata-rata tertimbang bergerak
                $newStock = $product->stock + $qty;
                $product->average_cost = round((($product->stock * $product->average_cost) + $sub) / $newStock, 4);

                StockService::apply($product, $qty, 'purchase', $purchase->id, $sub / $qty, 'Pembelian #' . $purchase->id);
                $total += $sub;
            }

            $total = round($total, 2);
            $paidNow = 0.0;
            if ($type === 'utang') {
                $paidNow = round((float) ($data['paid_amount'] ?? 0), 2);
                if ($paidNow >= $total) {
                    throw ValidationException::withMessages(['paid_amount' => 'Uang muka harus lebih kecil dari total. Untuk lunas, pilih pembayaran tunai.']);
                }
            }
            $purchase->update(['total' => $total, 'paid_amount' => $paidNow]);
            AuditLog::record('purchase.created', 'purchase', $purchase->id, 'Pembelian dicatat, total ' . \App\Support\Fmt::rp($total));

            return $purchase;
        });
    }

    /** Batalkan pembelian: stok dikurangi kembali (ditolak bila stok sudah terpakai). */
    public static function cancel(Purchase $purchase, ?string $reason): void
    {
        DB::transaction(function () use ($purchase, $reason) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);
            if ($purchase->status !== 'completed') {
                throw ValidationException::withMessages(['cancel' => 'Transaksi ini sudah dibatalkan.']);
            }
            if ($purchase->returns()->where('product_returns.status', 'completed')->exists()) {
                throw ValidationException::withMessages(['cancel' => 'Pembelian ini sudah memiliki retur. Batalkan returnya lebih dulu.']);
            }
            if ($purchase->payablePayments()->where('payable_payments.status', 'completed')->exists()) {
                throw ValidationException::withMessages(['cancel' => 'Pembelian ini sudah memiliki pembayaran utang. Batalkan pembayarannya lebih dulu di menu Utang.']);
            }

            foreach ($purchase->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                if ($product->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'cancel' => "Tidak bisa membatalkan: stok {$product->name} sudah terpakai/terjual. Lakukan penyesuaian stok jika perlu.",
                    ]);
                }

                $remaining = $product->stock - $item->quantity;
                if ($remaining > 0) {
                    $product->average_cost = round(max(0, ($product->stock * $product->average_cost - $item->subtotal) / $remaining), 4);
                }
                StockService::apply($product, -$item->quantity, 'purchase_cancel', $purchase->id,
                    $item->subtotal / $item->quantity, 'Batal pembelian #' . $purchase->id);
            }

            $purchase->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => $reason]);
            AuditLog::record('purchase.cancelled', 'purchase', $purchase->id, 'Pembelian dibatalkan. Alasan: ' . ($reason ?: '-'));
        });
    }
}
