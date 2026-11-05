<?php

namespace Database\Seeders;

use App\Models\JenjangPendidikan;
use App\Models\User;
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

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => bcrypt('password')]
        );

        JenjangPendidikan::firstOrCreate(
            ['nama' => 'SD'],
            ['deskripsi' => 'Kelas 1 sampai 6', 'urutan' => 1]
        );

        JenjangPendidikan::firstOrCreate(
            ['nama' => 'SMP'],
            ['deskripsi' => 'Kelas 7 sampai 9', 'urutan' => 2]
        );
    }
}
