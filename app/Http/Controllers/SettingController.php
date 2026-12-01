<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function index()
    {
        return view('settings.index', [
            'business' => Auth::user()->business,
            'categories' => ExpenseCategory::orderBy('name')->get(),
        ]);
    }

    public function updateStock(Request $request)
    {
        $data = $request->validate(['default_min_stock' => ['required', 'numeric', 'min:0', 'max:999999']]);
        Auth::user()->business->update($data);
        return back()->with('success', 'Batas stok minimum default disimpan.');
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('expense_categories')->where('user_id', Auth::id())],
        ]);
        ExpenseCategory::create($data);
        return back()->with('success', 'Kategori pengeluaran ditambahkan.');
    }

    public function destroyCategory(ExpenseCategory $category)
    {
        if (Expense::where('expense_category_id', $category->id)->exists()) {
            return back()->withErrors(['category' => 'Kategori ini sudah dipakai pada catatan pengeluaran dan tidak bisa dihapus.']);
        }
        $category->delete();
        return back()->with('success', 'Kategori dihapus.');
    }
}
