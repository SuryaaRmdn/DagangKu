<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Sale;
use App\Support\Fmt;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    /**
     * Simpan penjualan. Semua angka dihitung ulang di server;
     * HPP diambil dari biaya rata-rata produk saat transaksi (snapshot).
     */
    public static function create(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            $prefix = 'INV-' . Carbon::parse($data['date'])->format('Ymd') . '-';
            $last = Sale::where('invoice_no', 'like', $prefix . '%')->lockForUpdate()->orderByDesc('invoice_no')->value('invoice_no');
            $invoice = $prefix . str_pad((string) ($last ? ((int) substr($last, -4)) + 1 : 1), 4, '0', STR_PAD_LEFT);

            $sale = Sale::create([
                'date' => $data['date'],
                'invoice_no' => $invoice,
                'payment_method' => $data['payment_method'],
                'customer_id' => $data['customer_id'] ?? null,
                'due_date' => $data['payment_method'] === 'piutang' ? ($data['due_date'] ?? null) : null,
                'note' => $data['note'] ?? null,
                'status' => 'completed',
            ]);

            $subtotal = 0;
            foreach ($data['items'] as $row) {
                $product = Product::lockForUpdate()->find($row['product_id']);
                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages(['items' => 'Produk tidak ditemukan atau tidak aktif.']);
                }

                $qty = round((float) $row['quantity'], 2);
                $price = round((float) ($row['unit_price'] ?? $product->selling_price), 2);
                $line = round($qty * $price, 2);
                $disc = min(round((float) ($row['discount'] ?? 0), 2), $line);
                $sub = round($line - $disc, 2);

                $sale->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'unit_cost_snapshot' => $product->average_cost,
                    'discount' => $disc,
                    'subtotal' => $sub,
                ]);

                StockService::apply($product, -$qty, 'sale', $sale->id, $product->average_cost, "Penjualan {$invoice}");
                $subtotal += $sub;
            }

            $discount = min(round((float) ($data['discount'] ?? 0), 2), $subtotal);
            $total = round($subtotal - $discount, 2);

            if ($data['payment_method'] === 'tunai') {
                $paid = round((float) ($data['paid'] ?? 0), 2);
                if ($paid < $total) {
                    throw ValidationException::withMessages(['paid' => 'Uang diterima kurang dari total tagihan (' . Fmt::rp($total) . ').']);
                }
                $change = round($paid - $total, 2);
            } elseif ($data['payment_method'] === 'piutang') {
                // Dijual secara kredit: 'paid' = uang muka, sisanya menjadi piutang pelanggan.
                if (empty($data['customer_id'])) {
                    throw ValidationException::withMessages(['customer_id' => 'Pilih pelanggan untuk penjualan piutang.']);
                }
                $paid = round((float) ($data['paid'] ?? 0), 2);
                if ($paid >= $total) {
                    throw ValidationException::withMessages(['paid' => 'Uang muka harus lebih kecil dari total. Untuk lunas, pilih metode tunai atau transfer.']);
                }
                $change = 0;
            } else {
                $paid = $total;
                $change = 0;
            }

            $sale->update([
                'subtotal' => round($subtotal, 2), 'discount' => $discount, 'total' => $total,
                'paid' => $paid, 'change_amount' => $change,
            ]);
            AuditLog::record('sale.created', 'sale', $sale->id, "Penjualan {$invoice} total " . Fmt::rp($total));

            return $sale;
        });
    }

    /** Batalkan penjualan: stok dikembalikan pada biaya snapshot, transaksi tetap tersimpan. */
    public static function cancel(Sale $sale, ?string $reason): void
    {
        DB::transaction(function () use ($sale, $reason) {
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);
            if ($sale->status !== 'completed') {
                throw ValidationException::withMessages(['cancel' => 'Transaksi ini sudah dibatalkan.']);
            }
            if ($sale->returns()->where('product_returns.status', 'completed')->exists()) {
                throw ValidationException::withMessages(['cancel' => 'Penjualan ini sudah memiliki retur. Batalkan returnya lebih dulu.']);
            }
            if ($sale->receivablePayments()->where('receivable_payments.status', 'completed')->exists()) {
                throw ValidationException::withMessages(['cancel' => 'Penjualan ini sudah menerima pembayaran piutang. Batalkan pembayarannya lebih dulu di menu Piutang.']);
            }

            foreach ($sale->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                $newStock = $product->stock + $item->quantity;
                $product->average_cost = round((($product->stock * $product->average_cost) + ($item->quantity * $item->unit_cost_snapshot)) / $newStock, 4);
                StockService::apply($product, $item->quantity, 'sale_cancel', $sale->id, $item->unit_cost_snapshot, "Batal penjualan {$sale->invoice_no}");
            }

            $sale->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => $reason]);
            AuditLog::record('sale.cancelled', 'sale', $sale->id, "Penjualan {$sale->invoice_no} dibatalkan. Alasan: " . ($reason ?: '-'));
        });
    }
}
