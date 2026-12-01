<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\ProductReturnItem;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Support\Fmt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Retur penjualan (pelanggan mengembalikan barang) dan retur pembelian (barang dikembalikan ke pemasok).
 * Nilai retur dipotongkan lebih dulu ke sisa piutang/utang transaksi aslinya; sisanya dikembalikan/diterima tunai.
 */
class ReturnService
{
    /** Jumlah yang sudah diretur untuk satu baris transaksi (hanya retur yang berstatus selesai). */
    private static function alreadyReturned(string $column, int $itemId): float
    {
        return (float) ProductReturnItem::where($column, $itemId)
            ->whereIn('product_return_id', ProductReturn::completed()->select('id'))
            ->sum('quantity');
    }

    /** @param array $data sale_id, date, reason, note, refund_method, items[] => [sale_item_id, quantity] */
    public static function createForSale(array $data): ProductReturn
    {
        return DB::transaction(function () use ($data) {
            $sale = Sale::lockForUpdate()->findOrFail($data['sale_id']);
            if ($sale->status !== 'completed') {
                throw ValidationException::withMessages(['sale_id' => 'Penjualan yang dibatalkan tidak bisa diretur.']);
            }

            $ratio = $sale->subtotal > 0 ? $sale->total / $sale->subtotal : 1;
            $return = ProductReturn::create([
                'type' => 'sale', 'sale_id' => $sale->id, 'date' => $data['date'],
                'reason' => $data['reason'] ?? null, 'note' => $data['note'] ?? null,
                'refund_method' => $data['refund_method'] ?? 'tunai', 'status' => 'completed',
            ]);

            $total = 0;
            $count = 0;
            foreach ($data['items'] as $row) {
                $qty = round((float) ($row['quantity'] ?? 0), 2);
                if ($qty <= 0) {
                    continue;
                }
                $item = SaleItem::where('sale_id', $sale->id)->find($row['sale_item_id'] ?? 0);
                if (! $item) {
                    throw ValidationException::withMessages(['items' => 'Baris barang tidak ditemukan pada penjualan ini.']);
                }
                $left = round($item->quantity - self::alreadyReturned('sale_item_id', $item->id), 2);
                if ($qty > $left + 0.004) {
                    throw ValidationException::withMessages(['items' => 'Jumlah retur melebihi sisa yang bisa diretur untuk barang pada baris ini (maksimal ' . Fmt::num($left) . ').']);
                }

                $unitValue = round($item->subtotal / $item->quantity * $ratio, 4);
                $value = round($qty * $unitValue, 2);

                $product = Product::lockForUpdate()->find($item->product_id);
                $newStock = $product->stock + $qty;
                $product->average_cost = round((($product->stock * $product->average_cost) + ($qty * $item->unit_cost_snapshot)) / $newStock, 4);
                StockService::apply($product, $qty, 'sale_return', $return->id, $item->unit_cost_snapshot, "Retur penjualan {$sale->invoice_no}");

                $return->items()->create([
                    'product_id' => $item->product_id, 'sale_item_id' => $item->id, 'quantity' => $qty,
                    'unit_value' => $unitValue, 'unit_cost' => $item->unit_cost_snapshot, 'subtotal' => $value,
                ]);
                $total += $value;
                $count++;
            }

            if ($count === 0) {
                throw ValidationException::withMessages(['items' => 'Isi jumlah retur untuk minimal satu barang.']);
            }

            $total = round($total, 2);
            $offset = $sale->isCredit() ? min($total, $sale->outstanding()) : 0.0;
            $return->update(['total' => $total, 'offset_amount' => round($offset, 2), 'refund_amount' => round($total - $offset, 2)]);
            AuditLog::record('return.sale_created', 'return', $return->id, "Retur penjualan {$sale->invoice_no} senilai " . Fmt::rp($total));

            return $return;
        });
    }

    /** @param array $data purchase_id, date, reason, note, refund_method, items[] => [purchase_item_id, quantity] */
    public static function createForPurchase(array $data): ProductReturn
    {
        return DB::transaction(function () use ($data) {
            $purchase = Purchase::lockForUpdate()->findOrFail($data['purchase_id']);
            if ($purchase->status !== 'completed') {
                throw ValidationException::withMessages(['purchase_id' => 'Pembelian yang dibatalkan tidak bisa diretur.']);
            }

            $return = ProductReturn::create([
                'type' => 'purchase', 'purchase_id' => $purchase->id, 'date' => $data['date'],
                'reason' => $data['reason'] ?? null, 'note' => $data['note'] ?? null,
                'refund_method' => $data['refund_method'] ?? 'tunai', 'status' => 'completed',
            ]);

            $total = 0;
            $count = 0;
            foreach ($data['items'] as $row) {
                $qty = round((float) ($row['quantity'] ?? 0), 2);
                if ($qty <= 0) {
                    continue;
                }
                $item = PurchaseItem::where('purchase_id', $purchase->id)->find($row['purchase_item_id'] ?? 0);
                if (! $item) {
                    throw ValidationException::withMessages(['items' => 'Baris barang tidak ditemukan pada pembelian ini.']);
                }
                $left = round($item->quantity - self::alreadyReturned('purchase_item_id', $item->id), 2);
                if ($qty > $left + 0.004) {
                    throw ValidationException::withMessages(['items' => 'Jumlah retur melebihi sisa yang bisa diretur untuk barang pada baris ini (maksimal ' . Fmt::num($left) . ').']);
                }

                $unitValue = round($item->subtotal / $item->quantity, 4);
                $value = round($qty * $unitValue, 2);

                $product = Product::lockForUpdate()->find($item->product_id);
                $remaining = $product->stock - $qty;
                if ($remaining > 0) {
                    $product->average_cost = round(max(0, ($product->stock * $product->average_cost - $value) / $remaining), 4);
                }
                // StockService menolak bila stok tidak cukup (barang sudah terjual)
                StockService::apply($product, -$qty, 'purchase_return', $return->id, $unitValue, 'Retur pembelian #' . $purchase->id);

                $return->items()->create([
                    'product_id' => $item->product_id, 'purchase_item_id' => $item->id, 'quantity' => $qty,
                    'unit_value' => $unitValue, 'unit_cost' => $unitValue, 'subtotal' => $value,
                ]);
                $total += $value;
                $count++;
            }

            if ($count === 0) {
                throw ValidationException::withMessages(['items' => 'Isi jumlah retur untuk minimal satu barang.']);
            }

            $total = round($total, 2);
            $offset = $purchase->isCredit() ? min($total, $purchase->outstanding()) : 0.0;
            $return->update(['total' => $total, 'offset_amount' => round($offset, 2), 'refund_amount' => round($total - $offset, 2)]);
            AuditLog::record('return.purchase_created', 'return', $return->id, "Retur pembelian #{$purchase->id} senilai " . Fmt::rp($total));

            return $return;
        });
    }

    /** Batalkan retur: stok dikembalikan ke kondisi sebelum retur. */
    public static function cancel(ProductReturn $return, ?string $reason): void
    {
        DB::transaction(function () use ($return, $reason) {
            $return = ProductReturn::lockForUpdate()->findOrFail($return->id);
            if ($return->status !== 'completed') {
                throw ValidationException::withMessages(['cancel' => 'Retur ini sudah dibatalkan.']);
            }

            foreach ($return->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                if ($return->type === 'sale') {
                    // barang yang tadinya dikembalikan pelanggan ditarik lagi dari stok
                    $remaining = $product->stock - $item->quantity;
                    if ($remaining > 0) {
                        $product->average_cost = round(max(0, ($product->stock * $product->average_cost - $item->quantity * $item->unit_cost) / $remaining), 4);
                    }
                    StockService::apply($product, -$item->quantity, 'sale_return_cancel', $return->id, $item->unit_cost, 'Batal retur penjualan #' . $return->id);
                } else {
                    $newStock = $product->stock + $item->quantity;
                    $product->average_cost = round((($product->stock * $product->average_cost) + $item->subtotal) / $newStock, 4);
                    StockService::apply($product, $item->quantity, 'purchase_return_cancel', $return->id, $item->unit_value, 'Batal retur pembelian #' . $return->id);
                }
            }

            $return->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => $reason]);
            AuditLog::record('return.cancelled', 'return', $return->id, 'Retur #' . $return->id . ' dibatalkan. Alasan: ' . ($reason ?: '-'));
        });
    }
}
