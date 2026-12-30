<?php

namespace Tests;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Roles and permissions are seeded once, right after the test database is migrated. */
    protected $seed = true;

    protected $seeder = RolePermissionSeeder::class;
}
