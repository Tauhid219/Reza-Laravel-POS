<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock and money ledgers plus the columns that make a sale safe to retry, void and return.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('sequence_key', 60)->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 30)->index();
            $table->decimal('quantity', 12, 2); // signed: + in, - out
            $table->decimal('balance_after', 12, 2);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->nullableMorphs('reference');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'created_at']);
        });

        Schema::create('customer_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_no', 50)->unique();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 30);
            $table->string('note')->nullable();
            $table->dateTime('paid_at')->index();
            $table->timestamps();
        });

        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_no', 50)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 30);
            $table->string('note')->nullable();
            $table->dateTime('paid_at')->index();
            $table->timestamps();
        });

        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            // Only set when the money physically went through that drawer
            $table->foreignId('cash_register_id')->nullable()->constrained('cash_registers')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('type', 30)->index();
            $table->string('payment_method', 30);
            $table->decimal('amount', 12, 2); // signed: + received, - paid out
            $table->nullableMorphs('reference');
            $table->string('note')->nullable();
            $table->dateTime('occurred_at')->index();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('client_token')->nullable()->unique()->after('invoice_no');
            $table->decimal('discount_rate', 5, 2)->nullable()->after('discount_amount');
            $table->decimal('trade_in_amount', 12, 2)->default(0)->after('total_cost');
            $table->decimal('returned_amount', 12, 2)->default(0)->after('due_amount');
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('returned_quantity', 12, 2)->default(0)->after('quantity');
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->decimal('returned_quantity', 12, 2)->default(0)->after('quantity');
        });

        Schema::table('order_payments', function (Blueprint $table) {
            $table->foreignId('customer_payment_id')->nullable()->constrained('customer_payments')->nullOnDelete();
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->decimal('returned_amount', 12, 2)->default(0)->after('due_amount');
        });

        Schema::table('cash_registers', function (Blueprint $table) {
            $table->decimal('expected_cash', 12, 2)->nullable()->after('cash_sales');
        });
    }

    public function down(): void
    {
        Schema::table('cash_registers', fn (Blueprint $table) => $table->dropColumn('expected_cash'));
        Schema::table('purchases', fn (Blueprint $table) => $table->dropColumn('returned_amount'));
        Schema::table('order_payments', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_payment_id'));
        Schema::table('purchase_items', fn (Blueprint $table) => $table->dropColumn('returned_quantity'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('returned_quantity'));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voided_by');
            $table->dropUnique(['client_token']);
            $table->dropColumn(['client_token', 'discount_rate', 'trade_in_amount', 'returned_amount', 'voided_at', 'void_reason']);
        });
        Schema::dropIfExists('cash_transactions');
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('customer_payments');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('document_sequences');
    }
};
