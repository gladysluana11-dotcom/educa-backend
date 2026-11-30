<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SeguridadSeeder::class,
            InstitucionSeeder::class,
            DemoSeeder::class, // RN-20: datos ficticios. Omitir en producción.
        ]);
    }
}
