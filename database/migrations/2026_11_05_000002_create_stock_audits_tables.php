<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Stock Audits Header Table
        Schema::create('stock_audits', function (Blueprint $table) {
            $table->id();
            $table->string('audit_no', 50)->unique();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->enum('status', ['draft', 'reconciled', 'cancelled'])->default('draft')->index();
            $table->unsignedInteger('total_items_audited')->default(0);
            $table->unsignedInteger('surplus_count')->default(0);
            $table->unsignedInteger('shortage_count')->default(0);
            $table->unsignedInteger('matched_count')->default(0);
            $table->decimal('total_variance_cost', 14, 2)->default(0.00);
            $table->timestamp('reconciled_at')->nullable();
            $table->foreignId('reconciled_by')->nullable()->constrained('users');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 2. Stock Audit Line Items
        Schema::create('stock_audit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_audit_id')->constrained('stock_audits')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('system_quantity', 12, 2)->default(0.00);
            $table->decimal('physical_quantity', 12, 2)->default(0.00);
            $table->decimal('variance_quantity', 12, 2)->default(0.00);
            $table->decimal('unit_cost', 12, 2)->default(0.00);
            $table->decimal('variance_cost', 14, 2)->default(0.00);
            $table->enum('reason', [
                'counting_error',
                'damaged',
                'theft_shrinkage',
                'supplier_variance',
                'expired',
                'other'
            ])->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['stock_audit_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_audit_items');
        Schema::dropIfExists('stock_audits');
    }
};

