<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('photo')->nullable()->after('email');
        });

        Schema::create('business_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('business_name');
            $t->string('owner_name')->nullable();
            $t->string('type')->nullable();
            $t->string('phone', 30)->nullable();
            $t->text('address')->nullable();
            $t->text('description')->nullable();
            $t->string('logo')->nullable();
            $t->string('currency', 3)->default('IDR');
            $t->date('started_at')->nullable();
            $t->text('notes')->nullable();
            $t->decimal('default_min_stock', 14, 2)->default(5);
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('description')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'name']);
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('sku', 60)->nullable();
            $t->string('unit', 30)->default('pcs');
            $t->decimal('selling_price', 15, 2)->default(0);
            $t->decimal('average_cost', 15, 4)->default(0);
            $t->decimal('stock', 14, 2)->default(0);
            $t->decimal('min_stock', 14, 2)->default(5);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['user_id', 'name']);
            $t->unique(['user_id', 'sku']);
        });

        Schema::create('capitals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('type', 20)->default('tambahan'); // awal | tambahan
            $t->decimal('amount', 15, 2);
            $t->string('source')->nullable();
            $t->text('note')->nullable();
            $t->string('status', 20)->default('completed');
            $t->timestamps();
            $t->index(['user_id', 'date']);
        });

        Schema::create('purchases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('supplier')->nullable();
            $t->string('reference_no', 60)->nullable();
            $t->decimal('total', 15, 2)->default(0);
            $t->string('status', 20)->default('completed');
            $t->text('note')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'date']);
        });

        Schema::create('purchase_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity', 14, 2);
            $t->decimal('unit_cost', 15, 2);
            $t->decimal('discount', 15, 2)->default(0);
            $t->decimal('subtotal', 15, 2);
            $t->timestamps();
            $t->index('product_id');
        });

        Schema::create('sales', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('invoice_no', 40);
            $t->decimal('subtotal', 15, 2)->default(0);
            $t->decimal('discount', 15, 2)->default(0);
            $t->decimal('total', 15, 2)->default(0);
            $t->decimal('paid', 15, 2)->default(0);
            $t->decimal('change_amount', 15, 2)->default(0); // "change" di spesifikasi
            $t->string('payment_method', 30)->default('tunai');
            $t->string('status', 20)->default('completed');
            $t->text('note')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'invoice_no']);
            $t->index(['user_id', 'date']);
        });

        Schema::create('sale_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity', 14, 2);
            $t->decimal('unit_price', 15, 2);
            $t->decimal('unit_cost_snapshot', 15, 4);
            $t->decimal('discount', 15, 2)->default(0);
            $t->decimal('subtotal', 15, 2);
            $t->timestamps();
            $t->index('product_id');
        });

        Schema::create('expense_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->timestamps();
            $t->unique(['user_id', 'name']);
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('expense_category_id')->nullable()->constrained()->nullOnDelete();
            $t->date('date');
            $t->decimal('amount', 15, 2);
            $t->string('payment_method', 30)->default('tunai');
            $t->text('note')->nullable();
            $t->string('receipt_path')->nullable();
            $t->string('status', 20)->default('completed');
            $t->timestamps();
            $t->index(['user_id', 'date']);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('reference_type', 30); // initial|purchase|purchase_cancel|sale|sale_cancel|adjustment
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->decimal('quantity_change', 14, 2);
            $t->decimal('stock_after', 14, 2);
            $t->decimal('unit_cost', 15, 4)->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'product_id']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('action', 60);
            $t->string('entity_type', 60)->nullable();
            $t->unsignedBigInteger('entity_id')->nullable();
            $t->text('description')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'stock_movements', 'expenses', 'expense_categories', 'sale_items', 'sales',
                  'purchase_items', 'purchases', 'capitals', 'products', 'categories', 'business_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('photo'));
    }
};
