<?php

namespace Database\Factories;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kelas>
 */
class KelasFactory extends Factory
{
    protected $model = Kelas::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama'         => 'Kelas ' . fake()->unique()->bothify('??-#'),
            'id_mapel'     => MataPelajaran::factory(),
            'id_pengajar'  => User::factory(),
            'tahun_ajaran' => '2026-2027',
            'kuota'        => 30,
            'status_aktif' => true,
        ];
    }

    /**
     * Tandai kelas sebagai nonaktif.
     */
    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_aktif' => false,
        ]);
    }
}
