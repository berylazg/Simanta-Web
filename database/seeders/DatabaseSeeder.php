<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            KategoriTagihanSeeder::class,
        ]);

        User::firstOrCreate(
            ['email' => 'admin@simanta.com'],
            [
                'name'     => 'Admin SIMANTA',
                'password' => Hash::make('password123'),
                'role'     => 'admin',
            ]
        );
    }
}
