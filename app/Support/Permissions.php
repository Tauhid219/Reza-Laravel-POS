<?php

namespace App\Support;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Single source of truth for permission names and which built-in role gets them.
 * Admin always receives everything.
 */
class Permissions
{
    /** permission => roles (besides Admin) that receive it by default */
    public const MAP = [
        'dashboard.view' => ['Manager', 'Cashier'],

        'pos.access' => ['Manager', 'Cashier'],
        'pos.price_override' => ['Manager'],
        'pos.discount_unlimited' => ['Manager'],
        'pos.trade_in' => ['Manager', 'Cashier'],
        'order.view' => ['Manager', 'Cashier'],
        'order.create' => ['Manager', 'Cashier'],
        'order.delete' => [],
        'order.return' => ['Manager'],
        'order.due_payment' => ['Manager'],

        'product.view' => ['Manager'],
        'product.create' => ['Manager'],
        'product.edit' => ['Manager'],
        'product.delete' => [],
        'category.manage' => ['Manager'],
        'unit.manage' => ['Manager'],
        'brand.manage' => ['Manager'],
        'stock.adjust' => ['Manager'],

        'purchase.view' => ['Manager'],
        'purchase.create' => ['Manager'],
        'purchase.edit' => ['Manager'],
        'purchase.delete' => [],
        'purchase.return' => ['Manager'],
        'supplier.manage' => ['Manager'],
        'supplier.payment' => ['Manager'],

        'customer.view' => ['Manager', 'Cashier'],
        'customer.create' => ['Manager', 'Cashier'],
        'customer.edit' => ['Manager'],
        'customer.delete' => [],
        'customer.ledger' => ['Manager'],

        'cash_register.access' => ['Manager', 'Cashier'],
        'cash_register.open' => ['Manager', 'Cashier'],
        'cash_register.close' => ['Manager', 'Cashier'],
        'cash_register.view_history' => ['Manager'],

        'warranty.manage' => ['Manager', 'Cashier'],

        'expense.view' => ['Manager'],
        'expense.create' => ['Manager'],
        'expense.delete' => [],

        'report.sales' => ['Manager'],
        'report.purchases' => ['Manager'],
        'report.profit_loss' => ['Manager'],
        'report.stock' => ['Manager'],

        'accounting.close' => [],
        'accounting.export' => [],
        'activity.view' => [],
        'backup.manage' => [],

        'user.view' => [],
        'user.create' => [],
        'user.edit' => [],
        'user.delete' => [],
        'role.manage' => [],
        'setting.manage' => [],
    ];

    /**
     * Create permissions that do not exist yet and grant only those, so a
     * shop's own role customisation is never overwritten.
     */
    public static function syncMissing(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $existing = Permission::pluck('name')->all();
        $created = array_diff(array_keys(self::MAP), $existing);

        foreach ($created as $name) {
            Permission::create(['name' => $name]);
        }

        $registrar->forgetCachedPermissions();

        foreach (Role::all() as $role) {
            $grant = array_filter($created, fn ($name) => $role->name === 'Admin' || in_array($role->name, self::MAP[$name], true));
            if ($grant) {
                $role->givePermissionTo(array_values($grant));
            }
        }

        $registrar->forgetCachedPermissions();
    }

    /** @return list<string> */
    public static function forRole(string $role): array
    {
        return array_keys(array_filter(self::MAP, fn ($roles) => $role === 'Admin' || in_array($role, $roles, true)));
    }
}
