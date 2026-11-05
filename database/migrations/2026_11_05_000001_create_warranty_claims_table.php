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
        Schema::create('warranty_claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_no', 50)->unique();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_serial_id')->nullable()->constrained('product_serials')->nullOnDelete();
            $table->string('serial_number', 191);
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name', 191);
            $table->string('customer_phone', 50);
            $table->text('problem_description');
            $table->string('physical_condition', 255)->nullable();
            $table->string('accessories_included', 255)->nullable();
            
            // RMA Lifecycle Status
            $table->enum('status', [
                'received_in_store',
                'sent_to_supplier',
                'received_from_supplier',
                'ready_for_delivery',
                'delivered_to_customer',
                'rejected'
            ])->default('received_in_store')->index();

            // Supplier / Distributor Service Tracking
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('supplier_challan_no', 100)->nullable();
            $table->dateTime('sent_to_supplier_at')->nullable();
            $table->dateTime('received_from_supplier_at')->nullable();
            
            // Resolution
            $table->enum('resolution_type', ['repaired', 'replaced', 'refunded', 'rejected'])->nullable();
            $table->string('new_serial_number', 191)->nullable();
            $table->text('resolution_notes')->nullable();

            // Delivery to Customer
            $table->dateTime('delivered_at')->nullable();
            $table->foreignId('received_by')->constrained('users');
            $table->foreignId('delivered_by')->nullable()->constrained('users');
            $table->text('notes')->nullable();

            $table->timestamps();

            // Additional indexes
            $table->index('serial_number');
            $table->index('customer_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warranty_claims');
    }
};

