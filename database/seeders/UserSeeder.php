<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Pengajar
        User::updateOrCreate(
            ['email' => 'bayusamudera403@gmail.com'],
            [
                'name'     => 'Bayu Samudera',
                'password' => 'password123',
                'role'     => 'pengajar',
            ]
        );

        // 2. Siswa
        User::updateOrCreate(
            ['email' => 'siswa@belajaryuk.id'],
            [
                'name'     => 'Siswa A',
                'password' => 'password123',
                'role'     => 'siswa',
            ]
        );

        // 3. Admin 1 (adminganteng123@gmail.com)
        User::updateOrCreate(
            ['email' => 'adminganteng123@gmail.com'],
            [
                'name'     => 'Admin Ganteng',
                'password' => 'admin123',
                'role'     => 'admin',
            ]
        );

        // 4. Pengajar 2 (guru@belajaryuk.id)
        User::updateOrCreate(
            ['email' => 'guru@belajaryuk.id'],
            [
                'name'     => 'Guru BelajarYuk',
                'password' => 'password123',
                'role'     => 'pengajar',
            ]
        );
    }
}

