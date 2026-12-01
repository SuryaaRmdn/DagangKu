<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Drawing;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\BackupService;
use App\Services\CreditService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\ReturnService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DagangKuV2Test extends TestCase
{
    use RefreshDatabase;

    private function merchant(string $role = 'user'): User
    {
        $u = User::factory()->create();
        $u->role = $role;
        $u->save();
        $bp = new BusinessProfile(['business_name' => 'Usaha Uji']);
        $bp->user_id = $u->id;
        $bp->save();
        return $u;
    }

    private function product(array $o = []): Product
    {
        return Product::create($o + ['name' => 'Barang', 'unit' => 'pcs', 'selling_price' => 7000, 'average_cost' => 4000, 'stock' => 100, 'min_stock' => 5, 'is_active' => true]);
    }

    private function today(): string
    {
        return now()->toDateString();
    }

    public function test_range_includes_transactions_on_the_end_date(): void
    {
        $this->actingAs($this->merchant());
        $p = $this->product();
        SaleService::create(['date' => $this->today(), 'payment_method' => 'transfer', 'items' => [['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 7000]]]);

        $s = ReportService::summary($this->today(), $this->today());
        $this->assertEquals(7000, $s['omzet']);
        $this->assertEquals(7000, ReportService::daily($this->today(), $this->today())[0]['omzet']);
    }

    public function test_credit_sale_creates_receivable_and_payments_reduce_it(): void
    {
        $this->actingAs($this->merchant());
        $p = $this->product();
        $c = Customer::create(['name' => 'Pak Budi']);

        $sale = SaleService::create(['date' => $this->today(), 'payment_method' => 'piutang', 'customer_id' => $c->id, 'paid' => 2000,
            'items' => [['product_id' => $p->id, 'quantity' => 2, 'unit_price' => 7000]]]);
        $this->assertEquals(12000, $sale->refresh()->outstanding());

        CreditService::receivePayment($sale, ['date' => $this->today(), 'amount' => 5000, 'payment_method' => 'tunai']);
        $this->assertEquals(7000, Sale::find($sale->id)->outstanding());

        $this->expectException(ValidationException::class);
        CreditService::receivePayment($sale, ['date' => $this->today(), 'amount' => 99999, 'payment_method' => 'tunai']);
    }

    public function test_credit_sale_requires_customer(): void
    {
        $this->actingAs($this->merchant());
        $p = $this->product();
        $this->expectException(ValidationException::class);
        SaleService::create(['date' => $this->today(), 'payment_method' => 'piutang', 'paid' => 0, 'items' => [['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 7000]]]);
    }

    public function test_sale_return_restores_stock_offsets_receivable_and_reduces_revenue(): void
    {
        $this->actingAs($this->merchant());
        $p = $this->product(['stock' => 10]);
        $c = Customer::create(['name' => 'Bu Ani']);
        $sale = SaleService::create(['date' => $this->today(), 'payment_method' => 'piutang', 'customer_id' => $c->id, 'paid' => 0,
            'items' => [['product_id' => $p->id, 'quantity' => 4, 'unit_price' => 7000]]]);
        $this->assertEquals(6, $p->refresh()->stock);

        $item = $sale->items()->first();
        $ret = ReturnService::createForSale(['sale_id' => $sale->id, 'date' => $this->today(), 'items' => [['sale_item_id' => $item->id, 'quantity' => 1]]]);

        $this->assertEquals(7, $p->refresh()->stock);
        $this->assertEquals(7000, $ret->refresh()->total);
        $this->assertEquals(7000, $ret->offset_amount);
        $this->assertEquals(0, $ret->refund_amount);
        $this->assertEquals(21000, Sale::find($sale->id)->outstanding());
        $this->assertEquals(21000, ReportService::summary($this->today(), $this->today())['omzet']);

        ReturnService::cancel($ret, 'salah input');
        $this->assertEquals(6, $p->refresh()->stock);
        $this->assertEquals(28000, Sale::find($sale->id)->outstanding());
    }

    public function test_return_cannot_exceed_sold_quantity(): void
    {
        $this->actingAs($this->merchant());
        $p = $this->product();
        $sale = SaleService::create(['date' => $this->today(), 'payment_method' => 'transfer', 'items' => [['product_id' => $p->id, 'quantity' => 2, 'unit_price' => 7000]]]);
        $item = $sale->items()->first();

        $this->expectException(ValidationException::class);
        ReturnService::createForSale(['sale_id' => $sale->id, 'date' => $this->today(), 'items' => [['sale_item_id' => $item->id, 'quantity' => 3]]]);
    }

    public function test_purchase_on_credit_and_purchase_return(): void
    {
        $this->actingAs($this->merchant());
        $p = $this->product(['stock' => 0, 'average_cost' => 0]);
        $purchase = PurchaseService::create(['date' => $this->today(), 'supplier' => 'Grosir A', 'payment_type' => 'utang', 'paid_amount' => 1000,
            'items' => [['product_id' => $p->id, 'quantity' => 10, 'unit_cost' => 1000]]]);
        $this->assertEquals(9000, $purchase->refresh()->outstanding());

        $item = $purchase->items()->first();
        $ret = ReturnService::createForPurchase(['purchase_id' => $purchase->id, 'date' => $this->today(), 'items' => [['purchase_item_id' => $item->id, 'quantity' => 2]]]);
        $this->assertEquals(8, $p->refresh()->stock);
        $this->assertEquals(2000, $ret->refresh()->offset_amount);
        $this->assertEquals(7000, \App\Models\Purchase::find($purchase->id)->outstanding());
    }

    public function test_drawings_reduce_cash_but_not_profit(): void
    {
        $this->actingAs($this->merchant());
        Drawing::create(['date' => $this->today(), 'amount' => 50000, 'status' => 'completed']);

        $this->assertEquals(0, ReportService::summary($this->today(), $this->today())['net']);
        $this->assertEquals(-50000, ReportService::cashFlow($this->today(), $this->today())['net']);
    }

    public function test_backup_roundtrip_restores_data(): void
    {
        $user = $this->merchant();
        $this->actingAs($user);
        $p = $this->product(['stock' => 10]);
        SaleService::create(['date' => $this->today(), 'payment_method' => 'transfer', 'items' => [['product_id' => $p->id, 'quantity' => 2, 'unit_price' => 7000]]]);

        $backup = json_decode(json_encode(BackupService::export($user)), true);
        $this->assertCount(1, $backup['tables']['sales']);

        Product::query()->update(['name' => 'Rusak']);
        BackupService::restore($user, $backup);

        $this->assertSame(1, Sale::count());
        $this->assertSame('Barang', Product::first()->name);
        $this->assertEquals(8, Product::first()->stock);
    }

    public function test_pdf_endpoints_return_pdf(): void
    {
        $user = $this->merchant();
        $this->actingAs($user);
        $p = $this->product();
        $sale = SaleService::create(['date' => $this->today(), 'payment_method' => 'transfer', 'items' => [['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 7000]]]);

        foreach (['/laporan/pdf', "/penjualan/{$sale->id}/pdf", '/laporan/ekspor/penjualan?format=pdf', '/laporan/ekspor/piutang?format=pdf'] as $url) {
            $res = $this->get($url);
            $res->assertOk();
            $this->assertStringStartsWith('%PDF-1.4', $res->getContent());
        }
    }

    public function test_admin_pages_are_restricted(): void
    {
        $this->actingAs($this->merchant('user'))->get('/admin')->assertForbidden();
        $this->actingAs($this->merchant('admin'))->get('/admin')->assertOk();
    }

    public function test_forgot_password_pages_and_request(): void
    {
        $this->get('/lupa-sandi')->assertOk();
        $u = $this->merchant();
        $this->post('/lupa-sandi', ['email' => $u->email])->assertSessionHas('success');
    }

    public function test_pages_render_for_logged_in_user(): void
    {
        $this->actingAs($this->merchant());
        foreach (['/dashboard', '/penjualan/baru', '/pembelian/baru', '/piutang', '/utang', '/retur', '/retur/baru', '/prive', '/pelanggan', '/pemasok',
                  '/pelanggan/create', '/pemasok/create', '/backup', '/laporan', '/pengaturan'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
