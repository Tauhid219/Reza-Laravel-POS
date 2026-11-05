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
        // 1. Add serial tracking and warranty fields to products table
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_serial_tracked')->default(false)->after('barcode_type');
            $table->unsignedSmallInteger('warranty_months')->default(0)->after('is_serial_tracked');
        });

        // 2. Add serials tracking to purchase_items
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->text('serials_text')->nullable()->after('subtotal');
        });

        // 3. Create product_serials table for unique hardware item tracking
        Schema::create('product_serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('serial_number', 191)->unique()->index();
            $table->foreignId('purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
            $table->foreignId('purchase_item_id')->nullable()->constrained('purchase_items')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->enum('status', ['in_stock', 'sold', 'under_warranty', 'rma', 'returned', 'damaged'])->default('in_stock')->index();
            $table->unsignedSmallInteger('warranty_months')->default(0);
            $table->timestamp('warranty_expires_at')->nullable()->index();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();
        });

        // 4. Add serial relationship and warranty timestamp to order_items
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('product_serial_id')->nullable()->after('product_id')->constrained('product_serials')->nullOnDelete();
            $table->string('serial_number', 191)->nullable()->after('product_serial_id');
            $table->timestamp('warranty_expires_at')->nullable()->after('serial_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['product_serial_id']);
            $table->dropColumn(['product_serial_id', 'serial_number', 'warranty_expires_at']);
        });

        Schema::dropIfExists('product_serials');

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn('serials_text');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_serial_tracked', 'warranty_months']);
        });
    }
};

