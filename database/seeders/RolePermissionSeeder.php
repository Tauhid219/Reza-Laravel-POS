<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (array_keys(Permissions::MAP) as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $managerRole = Role::firstOrCreate(['name' => 'Manager']);
        $cashierRole = Role::firstOrCreate(['name' => 'Cashier']);

        foreach ([$adminRole, $managerRole, $cashierRole] as $role) {
            $role->syncPermissions(Permissions::forRole($role->name));
        }

        // Create Seed Users
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Super Admin',
                'username' => 'admin',
                'phone' => '01700000001',
                'password' => Hash::make('password'),
                'status' => true,
                'email_verified_at' => now(),
            ]
        );
        $adminUser->syncRoles([$adminRole]);

        $managerUser = User::firstOrCreate(
            ['email' => 'manager@gmail.com'],
            [
                'name' => 'Store Manager',
                'username' => 'manager',
                'phone' => '01700000002',
                'password' => Hash::make('password'),
                'status' => true,
                'email_verified_at' => now(),
            ]
        );
        $managerUser->syncRoles([$managerRole]);

        $cashierUser = User::firstOrCreate(
            ['email' => 'cashier@gmail.com'],
            [
                'name' => 'Store Cashier',
                'username' => 'cashier',
                'phone' => '01700000003',
                'password' => Hash::make('password'),
                'status' => true,
                'email_verified_at' => now(),
            ]
        );
        $cashierUser->syncRoles([$cashierRole]);
    }
}
