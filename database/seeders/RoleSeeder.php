<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'bodega']);
        Role::create(['name' => 'dentista']);
        Role::create(['name' => 'auditor']);
    }
}