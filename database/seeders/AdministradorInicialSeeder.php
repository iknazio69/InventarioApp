<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AdministradorInicialSeeder extends Seeder
{
    public function run(): void
    {
        $nombre = $this->command->ask('Nombre del administrador');
        $correo = strtolower(trim($this->command->ask('Correo del administrador')));
        $clave = $this->command->secret('Contraseña (mínimo 10 caracteres)');

        $validador = Validator::make(
            ['name' => $nombre, 'email' => $correo, 'password' => $clave],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:10'],
            ]
        );

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->command->error($error);
            }
            return;
        }

        $usuario = User::create([
            'name' => $nombre,
            'email' => $correo,
            'password' => Hash::make($clave),
            'email_verified_at' => now(),
        ]);

        $usuario->assignRole('admin');

        $this->command->info("Administrador {$correo} creado.");
    }
}