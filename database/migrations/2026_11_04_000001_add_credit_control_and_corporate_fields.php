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
        Schema::table('customers', function (Blueprint $table) {
            $table->string('company_name')->nullable()->after('name');
            $table->string('bin_vat_no', 100)->nullable()->after('phone');
            $table->string('nid_no', 100)->nullable()->after('bin_vat_no');
            $table->boolean('can_buy_on_due')->default(false)->after('total_due');
            $table->decimal('credit_limit', 12, 2)->default(0.00)->after('can_buy_on_due');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('attention_to')->nullable()->after('customer_id');
            $table->string('customer_bin', 100)->nullable()->after('attention_to');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['attention_to', 'customer_bin']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['company_name', 'bin_vat_no', 'nid_no', 'can_buy_on_due', 'credit_limit']);
        });
    }
};

