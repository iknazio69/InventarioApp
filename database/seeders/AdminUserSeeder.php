<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@clinica.com',
            'password' => bcrypt('12345678'),
        ]);

        $user->assignRole('admin');
    }
}