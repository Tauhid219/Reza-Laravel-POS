<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_no', 50)->unique();
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('total_amount', 12, 2); // incl. VAT
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('restocked_cost', 12, 2)->default(0);
            $table->decimal('due_adjusted', 12, 2)->default(0);
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->string('refund_method', 30)->nullable();
            $table->string('reason');
            $table->dateTime('returned_at')->index();
            $table->timestamps();
        });

        Schema::create('sale_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_return_id')->constrained('sale_returns')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('quantity', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->boolean('restocked')->default(true);
            $table->string('serial_number', 191)->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_no', 50)->unique();
            $table->foreignId('purchase_id')->constrained('purchases');
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('total_amount', 12, 2);
            $table->decimal('due_adjusted', 12, 2)->default(0);
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->string('refund_method', 30)->nullable();
            $table->string('reason');
            $table->dateTime('returned_at')->index();
            $table->timestamps();
        });

        Schema::create('purchase_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_return_id')->constrained('purchase_returns')->cascadeOnDelete();
            $table->foreignId('purchase_item_id')->constrained('purchase_items');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('quantity', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->text('serials_text')->nullable();
            $table->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_no', 50)->unique();
            $table->foreignId('expense_category_id')->constrained('expense_categories');
            $table->foreignId('user_id')->constrained('users');
            $table->date('expense_date')->index();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 30);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('expense_categories')->insert(array_map(
            fn ($name) => ['name' => $name, 'created_at' => $now, 'updated_at' => $now],
            ['Shop Rent', 'Staff Salary', 'Electricity & Utilities', 'Internet & Phone', 'Transport & Delivery', 'Packaging', 'Repair & Maintenance', 'Marketing', 'Entertainment', 'Other']
        ));
    }

    public function down(): void
    {
        foreach (['expenses', 'expense_categories', 'purchase_return_items', 'purchase_returns', 'sale_return_items', 'sale_returns'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
