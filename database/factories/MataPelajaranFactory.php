<?php

namespace Database\Factories;

use App\Models\JenjangPendidikan;
use App\Models\MataPelajaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MataPelajaran>
 */
class MataPelajaranFactory extends Factory
{
    protected $model = MataPelajaran::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode'       => strtoupper(fake()->unique()->lexify('MP-???')),
            'nama'       => fake()->words(2, true),
            'id_jenjang' => JenjangPendidikan::factory(),
        ];
    }
}
