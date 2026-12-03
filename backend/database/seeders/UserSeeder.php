<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Crea el usuario de prueba para entrar al sistema.
 *   Correo:     test@example.com
 *   Contraseña: password
 *
 * Se puede correr solo, sin tocar piezas ni empresas:
 *   php artisan db:seed --class=UserSeeder
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // updateOrCreate: si el correo ya existe lo actualiza, si no lo crea.
        // Así puedes correrlo varias veces sin duplicar usuarios.
        // La contraseña se cifra sola gracias al cast 'password' => 'hashed' del modelo User.
        User::updateOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Usuario de prueba', 'password' => 'password'],
        );
    }
}
