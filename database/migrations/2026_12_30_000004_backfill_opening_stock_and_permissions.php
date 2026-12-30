<?php

use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Brings an already-running shop up to date: gives existing stock an opening
 * ledger entry and grants the new permissions to the built-in roles.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')->where('stock_quantity', '<>', 0)->orderBy('id')->chunkById(500, function ($products) {
            DB::table('stock_movements')->insert($products->map(fn ($p) => [
                'product_id' => $p->id,
                'type' => 'opening',
                'quantity' => $p->stock_quantity,
                'balance_after' => $p->stock_quantity,
                'unit_cost' => $p->cost_price,
                'note' => 'Opening balance when stock ledger was introduced',
                'created_at' => now(),
                'updated_at' => now(),
            ])->all());
        });

        if (DB::table('roles')->exists()) {
            Permissions::syncMissing();
        }
    }

    public function down(): void
    {
        DB::table('stock_movements')->where('type', 'opening')->delete();
    }
};
