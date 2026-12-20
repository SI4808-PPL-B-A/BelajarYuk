<?php

namespace Database\Factories;

use App\Models\JenjangPendidikan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JenjangPendidikan>
 */
class JenjangPendidikanFactory extends Factory
{
    protected $model = JenjangPendidikan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama'      => 'Jenjang ' . fake()->unique()->numerify('##'),
            'deskripsi' => fake()->sentence(6),
            'urutan'    => fake()->numberBetween(1, 12),
        ];
    }
}
