<?php

namespace App\Http\Controllers;

use App\Models\PayablePayment;
use App\Models\Purchase;
use App\Services\CreditService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** Utang usaha: pembelian kredit yang belum dibayar ke pemasok. */
class PayableController extends Controller
{
    public function index(Request $request)
    {
        $all = CreditService::payables();
        $summary = CreditService::summarize($all);

        $status = $request->query('status', 'belum');
        $rows = match ($status) {
            'lunas' => $all->filter(fn ($p) => $p->outstanding() <= 0),
            'jatuh_tempo' => $all->filter(fn ($p) => $p->isOverdue()),
            'semua' => $all,
            default => $all->filter(fn ($p) => $p->outstanding() > 0),
        };
        if ($q = mb_strtolower(trim((string) $request->query('q')))) {
            $rows = $rows->filter(fn ($p) => str_contains(mb_strtolower(($p->reference_no ?? '') . ' ' . ($p->supplier ?? '')), $q));
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $per = 15;
        $paginator = new LengthAwarePaginator(
            $rows->values()->forPage($page, $per)->values(), $rows->count(), $per, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('payables.index', ['purchases' => $paginator, 'summary' => $summary, 'status' => $status]);
    }

    public function show(Purchase $purchase)
    {
        abort_unless($purchase->isCredit(), 404);

        return view('payables.show', [
            'purchase' => $purchase,
            'payments' => PayablePayment::where('purchase_id', $purchase->id)->latest('date')->latest('id')->get(),
            'paid' => $purchase->paymentsTotal(),
            'offset' => $purchase->offsetTotal(),
            'outstanding' => $purchase->outstanding(),
        ]);
    }

    public function pay(Request $request, Purchase $purchase)
    {
        abort_unless($purchase->isCredit(), 404);
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'payment_method' => ['required', 'in:tunai,transfer,lainnya'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        CreditService::payPayable($purchase, $data);

        return redirect()->route('payables.show', $purchase)->with('success', 'Pembayaran utang dicatat.');
    }

    public function cancelPayment(PayablePayment $payment)
    {
        CreditService::cancelPayablePayment($payment);
        return redirect()->route('payables.show', $payment->purchase_id)->with('success', 'Pembayaran dibatalkan. Sisa utang dihitung ulang.');
    }
}
