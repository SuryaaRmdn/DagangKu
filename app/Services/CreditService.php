<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\PayablePayment;
use App\Models\Purchase;
use App\Models\ReceivablePayment;
use App\Models\Sale;
use App\Support\Fmt;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Piutang usaha (tagihan ke pelanggan) dan utang usaha (kewajiban ke pemasok). */
class CreditService
{
    /** Semua penjualan piutang yang selesai, lengkap dengan total pembayaran & potongan retur. */
    public static function receivables(): Collection
    {
        return Sale::completed()->where('payment_method', 'piutang')->with('customer')
            ->withSum(['receivablePayments as payments_sum' => fn ($q) => $q->where('receivable_payments.status', 'completed')], 'amount')
            ->withSum(['returns as offset_sum' => fn ($q) => $q->where('product_returns.status', 'completed')], 'offset_amount')
            ->orderBy('due_date')->orderBy('id')->get();
    }

    /** Semua pembelian utang yang selesai. */
    public static function payables(): Collection
    {
        return Purchase::completed()->where('payment_type', 'utang')->with('supplierRecord')
            ->withSum(['payablePayments as payments_sum' => fn ($q) => $q->where('payable_payments.status', 'completed')], 'amount')
            ->withSum(['returns as offset_sum' => fn ($q) => $q->where('product_returns.status', 'completed')], 'offset_amount')
            ->orderBy('due_date')->orderBy('id')->get();
    }

    /** Ringkasan: total sisa, jumlah transaksi belum lunas, jumlah & nilai yang lewat jatuh tempo. */
    public static function summarize(Collection $rows): array
    {
        $open = $rows->filter(fn ($r) => $r->outstanding() > 0);
        $overdue = $open->filter(fn ($r) => $r->isOverdue());

        return [
            'outstanding' => round((float) $open->sum(fn ($r) => $r->outstanding()), 2),
            'open_count' => $open->count(),
            'overdue_count' => $overdue->count(),
            'overdue_amount' => round((float) $overdue->sum(fn ($r) => $r->outstanding()), 2),
        ];
    }

    /** Catat pembayaran dari pelanggan untuk satu penjualan piutang. */
    public static function receivePayment(Sale $sale, array $data): ReceivablePayment
    {
        return DB::transaction(function () use ($sale, $data) {
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);
            if (! $sale->isCredit() || $sale->status !== 'completed') {
                throw ValidationException::withMessages(['amount' => 'Transaksi ini bukan piutang aktif.']);
            }
            $amount = round((float) $data['amount'], 2);
            $left = $sale->outstanding();
            if ($amount > $left + 0.004) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa piutang (' . Fmt::rp($left) . ').']);
            }

            $payment = ReceivablePayment::create([
                'sale_id' => $sale->id,
                'date' => $data['date'],
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'note' => $data['note'] ?? null,
                'status' => 'completed',
            ]);
            AuditLog::record('receivable.paid', 'sale', $sale->id, "Pembayaran piutang {$sale->invoice_no} sebesar " . Fmt::rp($amount));

            return $payment;
        });
    }

    public static function cancelReceivablePayment(ReceivablePayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment = ReceivablePayment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'completed') {
                return;
            }
            $payment->update(['status' => 'cancelled']);
            AuditLog::record('receivable.payment_cancelled', 'sale', $payment->sale_id, 'Pembayaran piutang ' . Fmt::rp($payment->amount) . ' dibatalkan');
        });
    }

    /** Catat pembayaran ke pemasok untuk satu pembelian utang. */
    public static function payPayable(Purchase $purchase, array $data): PayablePayment
    {
        return DB::transaction(function () use ($purchase, $data) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);
            if (! $purchase->isCredit() || $purchase->status !== 'completed') {
                throw ValidationException::withMessages(['amount' => 'Transaksi ini bukan utang aktif.']);
            }
            $amount = round((float) $data['amount'], 2);
            $left = $purchase->outstanding();
            if ($amount > $left + 0.004) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa utang (' . Fmt::rp($left) . ').']);
            }

            $payment = PayablePayment::create([
                'purchase_id' => $purchase->id,
                'date' => $data['date'],
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'note' => $data['note'] ?? null,
                'status' => 'completed',
            ]);
            AuditLog::record('payable.paid', 'purchase', $purchase->id, "Pembayaran utang pembelian #{$purchase->id} sebesar " . Fmt::rp($amount));

            return $payment;
        });
    }

    public static function cancelPayablePayment(PayablePayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment = PayablePayment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'completed') {
                return;
            }
            $payment->update(['status' => 'cancelled']);
            AuditLog::record('payable.payment_cancelled', 'purchase', $payment->purchase_id, 'Pembayaran utang ' . Fmt::rp($payment->amount) . ' dibatalkan');
        });
    }
}
