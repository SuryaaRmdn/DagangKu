<?php

namespace App\Http\Controllers;

use App\Models\ProductReturn;
use App\Models\ProductReturnItem;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\ReturnService;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ReturnController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = Fmt::period($request);
        $q = ProductReturn::betweenDates($from, $to)->with(['sale', 'purchase'])->latest('date')->latest('id');
        if (in_array($request->query('type'), ['sale', 'purchase'], true)) {
            $q->where('type', $request->query('type'));
        }
        return view('returns.index', ['from' => $from, 'to' => $to, 'returns' => $q->paginate(15)->withQueryString()]);
    }

    /** Tanpa parameter: pilih transaksi asal. Dengan type & ref: form retur. */
    public function create(Request $request)
    {
        $type = $request->query('type');
        $ref = (int) $request->query('ref');

        if (! in_array($type, ['sale', 'purchase'], true) || $ref <= 0) {
            return view('returns.choose', [
                'sales' => Sale::completed()->with('customer')->latest('date')->latest('id')->limit(20)->get(),
                'purchases' => Purchase::completed()->latest('date')->latest('id')->limit(20)->get(),
            ]);
        }

        if ($type === 'sale') {
            $source = Sale::completed()->with('items.product')->findOrFail($ref);
            $returned = ProductReturnItem::whereIn('sale_item_id', $source->items->pluck('id'))
                ->whereIn('product_return_id', ProductReturn::completed()->select('id'))
                ->selectRaw('sale_item_id as item_id, sum(quantity) as q')->groupBy('sale_item_id')->pluck('q', 'item_id');
        } else {
            $source = Purchase::completed()->with('items.product')->findOrFail($ref);
            $returned = ProductReturnItem::whereIn('purchase_item_id', $source->items->pluck('id'))
                ->whereIn('product_return_id', ProductReturn::completed()->select('id'))
                ->selectRaw('purchase_item_id as item_id, sum(quantity) as q')->groupBy('purchase_item_id')->pluck('q', 'item_id');
        }

        $lines = $source->items->map(fn ($i) => ['item' => $i, 'left' => round($i->quantity - (float) ($returned[$i->id] ?? 0), 2)]);

        return view('returns.create', ['type' => $type, 'source' => $source, 'lines' => $lines]);
    }

    public function store(Request $request)
    {
        $rules = [
            'type' => ['required', 'in:sale,purchase'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['nullable', 'in:' . implode(',', array_keys(ProductReturn::REASONS))],
            'note' => ['nullable', 'string', 'max:500'],
            'refund_method' => ['required', 'in:tunai,transfer,lainnya'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ];
        if ($request->input('type') === 'purchase') {
            $rules['purchase_id'] = ['required', Rule::exists('purchases', 'id')->where('user_id', Auth::id())];
            $rules['items.*.purchase_item_id'] = ['required', 'integer'];
        } else {
            $rules['sale_id'] = ['required', Rule::exists('sales', 'id')->where('user_id', Auth::id())];
            $rules['items.*.sale_item_id'] = ['required', 'integer'];
        }
        $data = $request->validate($rules);

        $return = $data['type'] === 'sale' ? ReturnService::createForSale($data) : ReturnService::createForPurchase($data);

        return redirect()->route('returns.show', $return)->with('success', 'Retur dicatat. Stok sudah disesuaikan.');
    }

    public function show(ProductReturn $productReturn)
    {
        return view('returns.show', ['return' => $productReturn->load(['items.product', 'sale', 'purchase'])]);
    }

    public function cancel(Request $request, ProductReturn $productReturn)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        ReturnService::cancel($productReturn, $data['reason'] ?? null);

        return redirect()->route('returns.show', $productReturn)->with('success', 'Retur dibatalkan dan stok dikembalikan seperti semula.');
    }
}
