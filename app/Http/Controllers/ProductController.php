<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = Product::with('category')->orderBy('name');

        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%"));
        }
        if ($request->filled('category')) {
            $q->where('category_id', $request->query('category'));
        }
        match ($request->query('stock')) {
            'habis' => $q->where('stock', '<=', 0),
            'menipis' => $q->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock'),
            'aman' => $q->whereColumn('stock', '>', 'min_stock'),
            default => null,
        };

        return view('products.index', [
            'products' => $q->paginate(15)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('products.form', [
            'product' => new Product(['unit' => 'pcs', 'min_stock' => Auth::user()->business->default_min_stock, 'is_active' => true]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    private function rules(?Product $product = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:60', Rule::unique('products')->where('user_id', Auth::id())->ignore($product?->id)],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('user_id', Auth::id())],
            'unit' => ['required', 'string', 'max:30'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'min_stock' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'average_cost' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'stock' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $initial = (float) $data['stock'];
        $data['stock'] = 0;

        DB::transaction(function () use ($data, $initial) {
            $product = Product::create($data);
            if ($initial > 0) {
                $locked = Product::lockForUpdate()->find($product->id);
                StockService::apply($locked, $initial, 'initial', null, $locked->average_cost, 'Stok awal');
            }
            AuditLog::record('product.created', 'product', $product->id, "Produk {$product->name} dibuat");
        });

        return redirect()->route('products.index')->with('success', 'Produk ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('products.form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(Request $request, Product $product)
    {
        $rules = $this->rules($product);
        if ($product->stock <= 0) {
            $rules['average_cost'] = ['required', 'numeric', 'min:0', 'max:999999999999'];
        }
        $data = $request->validate($rules);
        $data['is_active'] = $request->boolean('is_active');
        $product->update($data);
        AuditLog::record('product.updated', 'product', $product->id, "Produk {$product->name} diperbarui");

        return redirect()->route('products.index')->with('success', 'Produk disimpan.');
    }

    public function destroy(Product $product)
    {
        if (PurchaseItem::where('product_id', $product->id)->exists() || SaleItem::where('product_id', $product->id)->exists()) {
            return back()->withErrors(['product' => 'Produk sudah dipakai di transaksi dan tidak bisa dihapus. Nonaktifkan produk ini sebagai gantinya.']);
        }
        $name = $product->name;
        $product->delete();
        AuditLog::record('product.deleted', 'product', null, "Produk {$name} dihapus");
        return redirect()->route('products.index')->with('success', 'Produk dihapus.');
    }

    public function adjustForm(Product $product)
    {
        return view('products.adjust', ['product' => $product]);
    }

    public function adjust(Request $request, Product $product)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:set,change'],
            'quantity' => ['required', 'numeric', 'max:999999999', 'min:-999999999'],
            'reason' => ['required', 'in:stok_opname,rusak,hilang,kedaluwarsa,koreksi,lainnya'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $product) {
            $p = Product::lockForUpdate()->findOrFail($product->id);
            $change = $data['mode'] === 'set' ? (float) $data['quantity'] - $p->stock : (float) $data['quantity'];
            if ($data['mode'] === 'set' && (float) $data['quantity'] < 0) {
                throw ValidationException::withMessages(['quantity' => 'Stok baru tidak boleh negatif.']);
            }
            if (abs($change) < 0.005) {
                throw ValidationException::withMessages(['quantity' => 'Tidak ada perubahan stok.']);
            }
            $note = str_replace('_', ' ', $data['reason']) . ($data['note'] ? ': ' . $data['note'] : '');
            StockService::apply($p, $change, 'adjustment', null, $p->average_cost, $note);
            AuditLog::record('stock.adjusted', 'product', $p->id, "Stok {$p->name} disesuaikan ({$change}). {$note}");
        });

        return redirect()->route('products.movements', $product)->with('success', 'Stok disesuaikan.');
    }

    public function movements(Product $product)
    {
        return view('products.movements', [
            'product' => $product,
            'movements' => StockMovement::where('product_id', $product->id)->latest('id')->paginate(20),
        ]);
    }
}
