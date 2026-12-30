<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/** What a real shop needs on day one, without any sample products or people. */
class ShopSetupSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolePermissionSeeder::class, SettingSeeder::class]);

        Customer::firstOrCreate(['is_walk_in' => true], ['name' => 'Walk-in Customer', 'total_due' => 0, 'status' => true]);

        foreach (['Piece' => 'pc', 'Kilogram' => 'kg', 'Liter' => 'ltr', 'Packet' => 'pkt', 'Box' => 'box'] as $name => $short) {
            Unit::firstOrCreate(['short_name' => $short], ['name' => $name]);
        }
    }
}
