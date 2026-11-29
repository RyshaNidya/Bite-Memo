<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserSeeder::class);

        // Data dummy hanya di lokal
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
