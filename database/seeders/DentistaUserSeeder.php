<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DentistaUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::create([
            'name' => 'Dentista Prueba',
            'email' => 'dentista@clinica.com',
            'password' => bcrypt('12345678'),
        ]);

        $user->assignRole('dentista');
    }
}