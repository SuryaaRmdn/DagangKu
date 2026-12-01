<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('products.categories', ['categories' => Category::withCount('products')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories')->where('user_id', Auth::id())],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        Category::create($data);
        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories')->where('user_id', Auth::id())->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        $category->update($data);
        return back()->with('success', 'Kategori disimpan.');
    }

    public function destroy(Category $category)
    {
        $category->delete(); // produk tetap ada, kategorinya menjadi kosong
        return back()->with('success', 'Kategori dihapus.');
    }
}
