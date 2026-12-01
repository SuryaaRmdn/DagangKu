<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\ExportService;
use App\Services\SaleService;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = Fmt::period($request);
        $q = Sale::betweenDates($from, $to)->with('customer')->withCount('items')->latest('date')->latest('id');
        if ($s = trim((string) $request->query('q'))) {
            $q->where('invoice_no', 'like', "%{$s}%");
        }
        if ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }
        return view('sales.index', ['from' => $from, 'to' => $to, 'sales' => $q->paginate(15)->withQueryString()]);
    }

    public function create()
    {
        return view('sales.create', [
            'products' => Product::where('is_active', true)->where('stock', '>', 0)->orderBy('name')->get(),
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['required', 'in:tunai,transfer,lainnya,piutang'],
            'customer_id' => ['nullable', 'required_if:payment_method,piutang', Rule::exists('customers', 'id')->where('user_id', Auth::id())],
            'due_date' => ['nullable', 'date', 'after_or_equal:date'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'paid' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('user_id', Auth::id())],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ]);

        $sale = SaleService::create($data);
        return redirect()->route('sales.show', $sale)->with('success', 'Penjualan berhasil disimpan.');
    }

    public function show(Sale $sale)
    {
        return view('sales.show', ['sale' => $sale->load(['items.product', 'customer']), 'business' => Auth::user()->business]);
    }

    public function pdf(Sale $sale)
    {
        $pdf = ExportService::salePdf($sale, Auth::user()->business->business_name ?? 'DagangKu');
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $sale->invoice_no);

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $name . '.pdf"']);
    }

    public function cancel(Request $request, Sale $sale)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        SaleService::cancel($sale, $data['reason'] ?? null);
        return redirect()->route('sales.show', $sale)->with('success', 'Penjualan dibatalkan dan stok dikembalikan.');
    }
}
