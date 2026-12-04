<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Usuario de prueba: test@example.com / password
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Su contraseña es pública: no debe existir fuera de local.
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('UserSeeder omitido: solo corre en local.');

            return;
        }

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Usuario de prueba', 'password' => 'password'],
        );
    }
}
