<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\Capital;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DagangKuTest extends TestCase
{
    use RefreshDatabase;

    private function merchant(?string $email = null): User
    {
        $u = User::factory()->create(['email' => $email ?? fake()->unique()->safeEmail()]);
        $bp = new BusinessProfile(['business_name' => 'Usaha Uji']);
        $bp->user_id = $u->id;
        $bp->save();
        return $u;
    }

    private function product(array $o = []): Product
    {
        return Product::create($o + ['name' => 'Barang', 'unit' => 'pcs', 'selling_price' => 7000, 'average_cost' => 4000, 'stock' => 100, 'min_stock' => 5, 'is_active' => true]);
    }

    public function test_guest_cannot_open_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/masuk');
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $this->merchant('a@test.id');
        $this->post('/daftar', ['name' => 'X', 'email' => 'a@test.id', 'password' => 'abc12345', 'password_confirmation' => 'abc12345'])
            ->assertSessionHasErrors('email');
    }

    public function test_user_cannot_access_another_users_data(): void
    {
        $a = $this->merchant();
        $b = $this->merchant();
        $this->actingAs($a);
        $p = $this->product();

        $this->actingAs($b)->get("/produk/{$p->id}/edit")->assertNotFound();
        $this->actingAs($b)->delete("/produk/{$p->id}")->assertNotFound();
        $this->assertSame(0, Product::count()); // scope: B tidak melihat produk A
    }

    public function test_purchase_adds_stock_and_updates_weighted_average_cost(): void
    {
        $this->actingAs($this->merchant());
        $p = $this->product(['stock' => 10, 'average_cost' => 1000]);

        PurchaseService::create(['date' => now()->toDateString(), 'items' => [['product_id' => $p->id, 'quantity' => 10, 'unit_cost' => 2000]]]);

        $p->refresh();
        $this->assertEquals(20, $p->stock);
        $this->assertEquals(1500, $p->average_cost);
    }

    public function test_sale_reduces_stock_and_oversell_leaves_no_partial_changes(): void
    {
        $this->actingAs($this->merchant());
        $p = $this->product(['stock' => 5]);

        SaleService::create(['date' => now()->toDateString(), 'payment_method' => 'transfer', 'items' => [['product_id' => $p->id, 'quantity' => 3, 'unit_price' => 7000]]]);
        $this->assertEquals(2, $p->refresh()->stock);

        try {
            SaleService::create(['date' => now()->toDateString(), 'payment_method' => 'transfer', 'items' => [['product_id' => $p->id, 'quantity' => 9, 'unit_price' => 7000]]]);
            $this->fail('Seharusnya ditolak');
        } catch (ValidationException) {
        }
        $this->assertEquals(2, $p->refresh()->stock);
        $this->assertSame(1, \App\Models\Sale::count());
    }

    public function test_cancel_sale_restores_stock_and_keeps_record(): void
    {
        $this->actingAs($this->merchant());
        $p = $this->product(['stock' => 10]);
        $sale = SaleService::create(['date' => now()->toDateString(), 'payment_method' => 'transfer', 'items' => [['product_id' => $p->id, 'quantity' => 4, 'unit_price' => 7000]]]);

        SaleService::cancel($sale, 'salah input');

        $this->assertEquals(10, $p->refresh()->stock);
        $this->assertSame('cancelled', $sale->refresh()->status);
        $this->assertSame(1, \App\Models\Sale::count());
    }

    public function test_profit_follows_spec_example_and_capital_is_not_revenue(): void
    {
        $this->actingAs($this->merchant());
        $p = $this->product(['stock' => 100, 'average_cost' => 4000]);
        $cat = ExpenseCategory::create(['name' => 'Listrik']);

        Capital::create(['date' => now()->toDateString(), 'type' => 'awal', 'amount' => 9000000, 'status' => 'completed']);
        SaleService::create(['date' => now()->toDateString(), 'payment_method' => 'transfer', 'items' => [['product_id' => $p->id, 'quantity' => 100, 'unit_price' => 7000]]]);
        Expense::create(['expense_category_id' => $cat->id, 'date' => now()->toDateString(), 'amount' => 150000, 'status' => 'completed']);

        $s = ReportService::summary(now()->toDateString(), now()->toDateString());
        $this->assertEquals(700000, $s['omzet']);
        $this->assertEquals(400000, $s['hpp']);
        $this->assertEquals(300000, $s['gross']);
        $this->assertEquals(150000, $s['net']);
        $this->assertEquals(21.43, $s['margin']);
    }

    public function test_cash_sale_requires_enough_payment(): void
    {
        $this->actingAs($this->merchant());
        $p = $this->product();
        $this->expectException(ValidationException::class);
        SaleService::create(['date' => now()->toDateString(), 'payment_method' => 'tunai', 'paid' => 1000, 'items' => [['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 7000]]]);
    }
}
