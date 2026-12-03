<?php

namespace Database\Seeders;

use App\Models\Part;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        // El usuario para hacer login (test@example.com / password).
        $this->call(UserSeeder::class);

        // 20 piezas de prueba con datos inventados por el factory.
        Part::factory(20)->create();

        // Al final: las empresas necesitan que ya existan piezas para repartirlas.
        $this->call(CompanySeeder::class);
    }
}
