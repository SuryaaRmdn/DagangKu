<?php

namespace App\Services;

use App\Models\Capital;
use App\Models\Drawing;
use App\Models\Expense;
use App\Models\PayablePayment;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Purchase;
use App\Models\ReceivablePayment;
use App\Models\Sale;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /** Query dasar item terjual milik user, hanya transaksi selesai pada rentang tanggal. */
    private static function soldItems(string $from, string $to)
    {
        return DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.user_id', Auth::id())
            ->where('sales.status', 'completed')
            ->whereDate('sales.date', '>=', $from)
            ->whereDate('sales.date', '<=', $to);
    }

    /** Query dasar item retur penjualan yang selesai pada rentang tanggal. */
    private static function returnedItems(string $from, string $to)
    {
        return DB::table('product_return_items')
            ->join('product_returns', 'product_returns.id', '=', 'product_return_items.product_return_id')
            ->where('product_returns.user_id', Auth::id())
            ->where('product_returns.status', 'completed')
            ->where('product_returns.type', 'sale')
            ->whereDate('product_returns.date', '>=', $from)
            ->whereDate('product_returns.date', '<=', $to);
    }

    private static function saleReturnsTotal(string $from, string $to): float
    {
        return (float) ProductReturn::completed()->where('type', 'sale')->betweenDates($from, $to)->sum('total');
    }

    public static function summary(string $from, string $to): array
    {
        $returns = self::saleReturnsTotal($from, $to);
        $omzet = (float) Sale::completed()->betweenDates($from, $to)->sum('total') - $returns;
        $hpp = (float) self::soldItems($from, $to)->sum(DB::raw('sale_items.quantity * sale_items.unit_cost_snapshot'))
            - (float) self::returnedItems($from, $to)->sum(DB::raw('product_return_items.quantity * product_return_items.unit_cost'));
        $opex = (float) Expense::completed()->betweenDates($from, $to)->sum('amount');
        $gross = $omzet - $hpp;
        $net = $gross - $opex;

        return [
            'omzet' => round($omzet, 2),
            'returns' => round($returns, 2),
            'hpp' => round($hpp, 2),
            'gross' => round($gross, 2),
            'opex' => round($opex, 2),
            'net' => round($net, 2),
            'loss' => $net < 0 ? round(abs($net), 2) : 0,
            'margin' => $omzet > 0 ? round($net / $omzet * 100, 2) : null,
            'sales_count' => Sale::completed()->betweenDates($from, $to)->count(),
            'purchase_count' => Purchase::completed()->betweenDates($from, $to)->count(),
            'purchase_total' => (float) Purchase::completed()->betweenDates($from, $to)->sum('total'),
        ];
    }

    /**
     * Arus kas tercatat (terpisah dari laba rugi). Penjualan/pembelian kredit hanya dihitung
     * sebesar uang muka; pelunasannya masuk lewat pembayaran piutang/utang.
     */
    public static function cashFlow(string $from, string $to): array
    {
        $capital = (float) Capital::completed()->betweenDates($from, $to)->sum('amount');

        $salesCash = (float) Sale::completed()->where('payment_method', '!=', 'piutang')->betweenDates($from, $to)->sum('total')
            + (float) Sale::completed()->where('payment_method', 'piutang')->betweenDates($from, $to)->sum('paid');
        $receivablePaid = (float) ReceivablePayment::completed()->betweenDates($from, $to)->sum('amount');
        $saleRefunds = (float) ProductReturn::completed()->where('type', 'sale')->betweenDates($from, $to)->sum('refund_amount');

        $purchasesCash = (float) Purchase::completed()->where('payment_type', '!=', 'utang')->betweenDates($from, $to)->sum('total')
            + (float) Purchase::completed()->where('payment_type', 'utang')->betweenDates($from, $to)->sum('paid_amount');
        $payablePaid = (float) PayablePayment::completed()->betweenDates($from, $to)->sum('amount');
        $purchaseRefunds = (float) ProductReturn::completed()->where('type', 'purchase')->betweenDates($from, $to)->sum('refund_amount');

        $expenses = (float) Expense::completed()->betweenDates($from, $to)->sum('amount');
        $drawings = (float) Drawing::completed()->betweenDates($from, $to)->sum('amount');

        $in = $capital + $salesCash + $receivablePaid + $purchaseRefunds;
        $out = $purchasesCash + $payablePaid + $expenses + $saleRefunds + $drawings;

        return [
            'capital' => $capital,
            'sales' => $salesCash,
            'receivable_paid' => $receivablePaid,
            'purchase_refunds' => $purchaseRefunds,
            'purchases' => $purchasesCash,
            'payable_paid' => $payablePaid,
            'sale_refunds' => $saleRefunds,
            'expenses' => $expenses,
            'drawings' => $drawings,
            'in' => $in,
            'out' => $out,
            'net' => $in - $out,
        ];
    }

    /** Data grafik harian: omzet, pengeluaran operasional, laba bersih. */
    public static function daily(string $from, string $to): array
    {
        $sales = Sale::completed()->betweenDates($from, $to)->toBase()
            ->selectRaw('DATE(sales.date) as d, sum(sales.total) as v')->groupByRaw('DATE(sales.date)')->pluck('v', 'd');
        $returns = ProductReturn::completed()->where('type', 'sale')->betweenDates($from, $to)->toBase()
            ->selectRaw('DATE(product_returns.date) as d, sum(product_returns.total) as v')->groupByRaw('DATE(product_returns.date)')->pluck('v', 'd');
        $expenses = Expense::completed()->betweenDates($from, $to)->toBase()
            ->selectRaw('DATE(expenses.date) as d, sum(expenses.amount) as v')->groupByRaw('DATE(expenses.date)')->pluck('v', 'd');
        $hpp = self::soldItems($from, $to)
            ->selectRaw('DATE(sales.date) as d, sum(sale_items.quantity * sale_items.unit_cost_snapshot) as v')
            ->groupByRaw('DATE(sales.date)')->pluck('v', 'd');
        $hppBack = self::returnedItems($from, $to)
            ->selectRaw('DATE(product_returns.date) as d, sum(product_return_items.quantity * product_return_items.unit_cost) as v')
            ->groupByRaw('DATE(product_returns.date)')->pluck('v', 'd');

        $rows = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $k = $day->toDateString();
            $o = (float) ($sales[$k] ?? 0) - (float) ($returns[$k] ?? 0);
            $e = (float) ($expenses[$k] ?? 0);
            $cost = (float) ($hpp[$k] ?? 0) - (float) ($hppBack[$k] ?? 0);
            $rows[] = [
                'date' => $day->format('d/m'),
                'omzet' => round($o, 2),
                'expense' => round($e, 2),
                'profit' => round($o - $cost - $e, 2),
            ];
        }
        return $rows;
    }

    public static function topProducts(string $from, string $to, int $limit = 10)
    {
        return self::soldItems($from, $to)
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->groupBy('sale_items.product_id', 'products.name', 'products.unit')
            ->selectRaw('products.name, products.unit, sum(sale_items.quantity) as qty, sum(sale_items.subtotal) as value')
            ->orderByDesc('qty')->limit($limit)->get();
    }

    public static function expenseByCategory(string $from, string $to)
    {
        return Expense::completed()->betweenDates($from, $to)
            ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->groupBy('expense_categories.name')
            ->selectRaw('expense_categories.name as name, sum(expenses.amount) as total')
            ->orderByDesc('total')->get();
    }

    public static function stock(): array
    {
        $products = Product::with('category')->orderBy('name')->get();
        return [
            'products' => $products,
            'value' => round($products->sum(fn ($p) => $p->stock * $p->average_cost), 2),
            'low' => $products->filter(fn ($p) => $p->is_active && $p->stock_status !== 'aman')->values(),
        ];
    }
}
