<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Isi di .env: BITEMEMO_EMAIL dan BITEMEMO_PASSWORD
        User::updateOrCreate(
            ['email' => env('BITEMEMO_EMAIL', 'me@bitememo.test')],
            [
                'name'     => 'Owner',
                'password' => Hash::make(env('BITEMEMO_PASSWORD', 'ganti-password-ini')),
            ]
        );
    }
}
