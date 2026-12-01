<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // --- Peran administrator ---
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('user');
            $t->boolean('is_active')->default(true);
        });
        // Akun paling awal otomatis menjadi administrator (bisa diubah lewat menu Admin).
        $first = DB::table('users')->orderBy('id')->value('id');
        if ($first) {
            DB::table('users')->where('id', $first)->update(['role' => 'admin']);
        }

        // --- Pemasok & pelanggan ---
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone', 30)->nullable();
            $t->text('address')->nullable();
            $t->text('note')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['user_id', 'name']);
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone', 30)->nullable();
            $t->text('address')->nullable();
            $t->text('note')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['user_id', 'name']);
        });

        // --- Pembelian: pemasok, utang usaha ---
        Schema::table('purchases', function (Blueprint $t) {
            $t->unsignedBigInteger('supplier_id')->nullable()->index();
            $t->string('payment_type', 10)->default('tunai'); // tunai | utang
            $t->date('due_date')->nullable();
            $t->decimal('paid_amount', 15, 2)->default(0);    // uang muka bila utang
        });

        // --- Penjualan: pelanggan, piutang usaha ---
        Schema::table('sales', function (Blueprint $t) {
            $t->unsignedBigInteger('customer_id')->nullable()->index();
            $t->date('due_date')->nullable();
        });

        // --- Prive (pengambilan pribadi pemilik) ---
        Schema::create('drawings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->decimal('amount', 15, 2);
            $t->string('payment_method', 30)->default('tunai');
            $t->text('note')->nullable();
            $t->string('status', 20)->default('completed');
            $t->timestamps();
            $t->index(['user_id', 'date']);
        });

        // --- Pembayaran piutang & utang ---
        Schema::create('receivable_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->decimal('amount', 15, 2);
            $t->string('payment_method', 30)->default('tunai');
            $t->text('note')->nullable();
            $t->string('status', 20)->default('completed');
            $t->timestamps();
            $t->index(['user_id', 'date']);
        });

        Schema::create('payable_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->decimal('amount', 15, 2);
            $t->string('payment_method', 30)->default('tunai');
            $t->text('note')->nullable();
            $t->string('status', 20)->default('completed');
            $t->timestamps();
            $t->index(['user_id', 'date']);
        });

        // --- Retur barang ---
        Schema::create('product_returns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10); // sale | purchase
            $t->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('purchase_id')->nullable()->constrained()->nullOnDelete();
            $t->date('date');
            $t->decimal('total', 15, 2)->default(0);
            $t->decimal('offset_amount', 15, 2)->default(0); // memotong piutang/utang
            $t->decimal('refund_amount', 15, 2)->default(0); // dikembalikan/diterima tunai
            $t->string('refund_method', 30)->default('tunai');
            $t->string('reason', 40)->nullable();
            $t->text('note')->nullable();
            $t->string('status', 20)->default('completed');
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'date']);
        });

        Schema::create('product_return_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_return_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('sale_item_id')->nullable()->index();
            $t->unsignedBigInteger('purchase_item_id')->nullable()->index();
            $t->decimal('quantity', 14, 2);
            $t->decimal('unit_value', 15, 4);       // nilai bersih per unit (setelah diskon)
            $t->decimal('unit_cost', 15, 4)->default(0); // HPP per unit saat retur penjualan
            $t->decimal('subtotal', 15, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['product_return_items', 'product_returns', 'payable_payments', 'receivable_payments', 'drawings', 'customers', 'suppliers'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('sales', function (Blueprint $t) {
            $t->dropIndex(['customer_id']);
            $t->dropColumn(['customer_id', 'due_date']);
        });
        Schema::table('purchases', function (Blueprint $t) {
            $t->dropIndex(['supplier_id']);
            $t->dropColumn(['supplier_id', 'payment_type', 'due_date', 'paid_amount']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['role', 'is_active']);
        });
    }
};
