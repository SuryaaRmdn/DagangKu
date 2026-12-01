<?php

namespace App\Http\Controllers;

use App\Models\ReceivablePayment;
use App\Models\Sale;
use App\Services\CreditService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** Piutang usaha: tagihan penjualan kredit ke pelanggan. */
class ReceivableController extends Controller
{
    public function index(Request $request)
    {
        $all = CreditService::receivables();
        $summary = CreditService::summarize($all);

        $status = $request->query('status', 'belum');
        $rows = match ($status) {
            'lunas' => $all->filter(fn ($s) => $s->outstanding() <= 0),
            'jatuh_tempo' => $all->filter(fn ($s) => $s->isOverdue()),
            'semua' => $all,
            default => $all->filter(fn ($s) => $s->outstanding() > 0),
        };
        if ($q = mb_strtolower(trim((string) $request->query('q')))) {
            $rows = $rows->filter(fn ($s) => str_contains(mb_strtolower($s->invoice_no . ' ' . ($s->customer?->name ?? '')), $q));
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $per = 15;
        $paginator = new LengthAwarePaginator(
            $rows->values()->forPage($page, $per)->values(), $rows->count(), $per, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('receivables.index', ['sales' => $paginator, 'summary' => $summary, 'status' => $status]);
    }

    public function show(Sale $sale)
    {
        abort_unless($sale->isCredit(), 404);
        $sale->load('customer');

        return view('receivables.show', [
            'sale' => $sale,
            'payments' => ReceivablePayment::where('sale_id', $sale->id)->latest('date')->latest('id')->get(),
            'paid' => $sale->paymentsTotal(),
            'offset' => $sale->offsetTotal(),
            'outstanding' => $sale->outstanding(),
        ]);
    }

    public function pay(Request $request, Sale $sale)
    {
        abort_unless($sale->isCredit(), 404);
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'payment_method' => ['required', 'in:tunai,transfer,lainnya'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        CreditService::receivePayment($sale, $data);

        return redirect()->route('receivables.show', $sale)->with('success', 'Pembayaran piutang dicatat.');
    }

    public function cancelPayment(ReceivablePayment $payment)
    {
        CreditService::cancelReceivablePayment($payment);
        return redirect()->route('receivables.show', $payment->sale_id)->with('success', 'Pembayaran dibatalkan. Sisa piutang dihitung ulang.');
    }
}
