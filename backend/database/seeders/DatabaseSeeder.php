<?php

namespace Database\Seeders;

use App\Models\Part;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(UserSeeder::class);

        Part::factory(20)->create();

        // Va al final: reparte las piezas ya creadas entre las empresas.
        $this->call(CompanySeeder::class);
    }
}
