<?php

namespace Database\Seeders;

use App\Models\Gudang;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'role' => 'owner',
                'password' => bcrypt('password'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'mandor@gmail.com'],
            [
                'name' => 'Mandor',
                'role' => 'mandor',
                'password' => bcrypt('password'),
            ]
        );

        Gudang::create([
            'nama' => 'Gudang A',
            'kode' => 'gudang-a',
            'is_active' => true,
        ]);

        $this->call(LogLingkunganSeeder::class);
    }
}
