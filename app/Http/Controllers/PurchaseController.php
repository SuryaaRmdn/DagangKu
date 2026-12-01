<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\Purchase;
use App\Services\PurchaseService;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = Fmt::period($request);
        $q = Purchase::betweenDates($from, $to)->withCount('items')->latest('date')->latest('id');
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('supplier', 'like', "%{$s}%")->orWhere('reference_no', 'like', "%{$s}%"));
        }
        return view('purchases.index', ['from' => $from, 'to' => $to, 'purchases' => $q->paginate(15)->withQueryString()]);
    }

    public function create()
    {
        return view('purchases.create', [
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'supplier_id' => ['nullable', Rule::exists('suppliers', 'id')->where('user_id', Auth::id())],
            'payment_type' => ['required', 'in:tunai,utang'],
            'due_date' => ['nullable', 'date', 'after_or_equal:date'],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'reference_no' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('user_id', Auth::id())],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ]);

        $purchase = PurchaseService::create($data);
        return redirect()->route('purchases.show', $purchase)->with('success', 'Pembelian disimpan. Stok dan biaya rata-rata sudah diperbarui.');
    }

    public function show(Purchase $purchase)
    {
        return view('purchases.show', ['purchase' => $purchase->load('items.product')]);
    }

    public function cancel(Request $request, Purchase $purchase)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        PurchaseService::cancel($purchase, $data['reason'] ?? null);
        return redirect()->route('purchases.show', $purchase)->with('success', 'Pembelian dibatalkan dan stok dikoreksi.');
    }
}
