<?php

namespace Database\Seeders;

use App\Models\BusinessProfile;
use App\Models\Capital;
use App\Models\Category;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SaleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class DatabaseSeeder extends Seeder
{
    /** Data demo: login demo@dagangku.test / password123 */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@dagangku.test'],
            ['name' => 'Bu Sari', 'password' => 'password123']
        );
        if ($user->business()->exists()) {
            return;
        }
        Auth::login($user); // agar isolasi data & user_id otomatis aktif

        $bp = new BusinessProfile(['business_name' => 'Warung Bu Sari', 'owner_name' => 'Bu Sari', 'type' => 'Warung sembako', 'phone' => '081234567890', 'address' => 'Cirebon, Jawa Barat']);
        $bp->user_id = $user->id;
        $bp->save();

        $cats = [];
        foreach (['Makanan', 'Minuman', 'Kebutuhan dapur'] as $n) {
            $cats[$n] = Category::create(['name' => $n]);
        }
        $exp = [];
        foreach (['Transportasi', 'Listrik', 'Air', 'Sewa', 'Kemasan', 'Internet', 'Upah', 'Lainnya'] as $n) {
            $exp[$n] = ExpenseCategory::create(['name' => $n]);
        }

        Capital::create(['date' => now()->startOfMonth()->toDateString(), 'type' => 'awal', 'amount' => 5000000, 'source' => 'Tabungan pribadi', 'status' => 'completed']);

        $items = [
            ['Beras 5 kg', 'BRS-5', 'Kebutuhan dapur', 'pak', 68000, 62000],
            ['Minyak goreng 1 L', 'MYK-1', 'Kebutuhan dapur', 'botol', 19000, 16500],
            ['Mi instan', 'MIE-1', 'Makanan', 'bungkus', 3500, 2800],
            ['Teh botol', 'TEH-1', 'Minuman', 'botol', 5000, 3600],
        ];
        $products = [];
        foreach ($items as [$name, $sku, $cat, $unit, $price, $cost]) {
            $products[$sku] = Product::create([
                'name' => $name, 'sku' => $sku, 'category_id' => $cats[$cat]->id, 'unit' => $unit,
                'selling_price' => $price, 'average_cost' => $cost, 'stock' => 0, 'min_stock' => 5, 'is_active' => true,
            ]);
        }

        $day = now()->subDays(6)->toDateString();
        PurchaseService::create([
            'date' => $day, 'supplier' => 'Grosir Makmur', 'reference_no' => 'PO-001',
            'items' => collect($products)->map(fn ($p, $sku) => [
                'product_id' => $p->id, 'quantity' => match ($sku) { 'MIE-1' => 100, 'TEH-1' => 40, default => 20 }, 'unit_cost' => $p->average_cost, 'discount' => 0,
            ])->values()->all(),
        ]);

        foreach ([5, 4, 3, 2, 1, 0] as $ago) {
            $date = now()->subDays($ago)->toDateString();
            SaleService::create([
                'date' => $date, 'payment_method' => $ago % 2 ? 'tunai' : 'transfer', 'paid' => 200000,
                'items' => [
                    ['product_id' => $products['MIE-1']->id, 'quantity' => 10 + $ago, 'unit_price' => 3500],
                    ['product_id' => $products['TEH-1']->id, 'quantity' => 4, 'unit_price' => 5000],
                    ['product_id' => $products['BRS-5']->id, 'quantity' => 1, 'unit_price' => 68000],
                ],
            ]);
        }

        Expense::create(['expense_category_id' => $exp['Listrik']->id, 'date' => now()->subDays(3)->toDateString(), 'amount' => 150000, 'payment_method' => 'transfer', 'note' => 'Token listrik', 'status' => 'completed']);
        Expense::create(['expense_category_id' => $exp['Transportasi']->id, 'date' => now()->subDay()->toDateString(), 'amount' => 35000, 'payment_method' => 'tunai', 'note' => 'Ongkos belanja grosir', 'status' => 'completed']);

        Auth::logout();
    }
}
