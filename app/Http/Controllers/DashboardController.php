<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\CreditService;
use App\Services\ReportService;
use App\Support\Fmt;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = Fmt::period($request);
        $today = now()->toDateString();

        $products = Product::where('is_active', true)->get();
        $low = $products->filter(fn ($p) => $p->stock_status !== 'aman')->values();

        $recent = Sale::latest('id')->limit(6)->get()->map(fn ($s) => [
            'type' => 'Penjualan', 'label' => $s->invoice_no, 'date' => $s->date, 'amount' => $s->total,
            'status' => $s->status, 'url' => route('sales.show', $s), 'sign' => '+',
        ])->concat(Purchase::latest('id')->limit(6)->get()->map(fn ($p) => [
            'type' => 'Pembelian', 'label' => $p->supplier ?: 'Pembelian #' . $p->id, 'date' => $p->date, 'amount' => $p->total,
            'status' => $p->status, 'url' => route('purchases.show', $p), 'sign' => '-',
        ]))->sortByDesc('date')->take(8)->values();

        return view('dashboard', [
            'from' => $from, 'to' => $to,
            's' => ReportService::summary($from, $to),
            'omzetToday' => (float) Sale::completed()->whereDate('date', $today)->sum('total'),
            'chart' => ReportService::daily($from, $to),
            'productCount' => $products->count(),
            'low' => $low,
            'recent' => $recent,
            'ar' => CreditService::summarize(CreditService::receivables()),
            'ap' => CreditService::summarize(CreditService::payables()),
        ]);
    }
}
