<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            MenuCatalogSeeder::class,
        ]);

        User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@cafe.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        User::query()->create([
            'name' => 'Cashier',
            'email' => 'cashier@cafe.test',
            'password' => bcrypt('password'),
            'role' => 'cashier',
        ]);

        User::query()->create([
            'name' => 'Barista',
            'email' => 'barista@cafe.test',
            'password' => bcrypt('password'),
            'role' => 'barista',
        ]);
    }
}
