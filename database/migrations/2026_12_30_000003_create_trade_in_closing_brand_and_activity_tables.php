<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('user_id')->constrained('users');
            $table->string('item_name');
            $table->string('serial_number', 191)->nullable();
            $table->string('condition_note')->nullable();
            $table->decimal('valuation', 12, 2);
            $table->timestamps();
        });

        Schema::create('period_closings', function (Blueprint $table) {
            $table->id();
            $table->date('period_start')->unique();
            $table->date('period_end')->index();
            $table->json('summary');
            $table->foreignId('closed_by')->constrained('users');
            $table->dateTime('closed_at');
            $table->timestamps();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('brand_id')->nullable()->after('category_id')->constrained('brands')->nullOnDelete();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40)->index();
            $table->nullableMorphs('subject');
            $table->string('subject_label')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::table('products', fn (Blueprint $table) => $table->dropConstrainedForeignId('brand_id'));
        foreach (['brands', 'period_closings', 'trade_ins'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
