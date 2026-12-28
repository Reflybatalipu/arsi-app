<?php

namespace Database\Factories;

use App\Models\AnggotaProyek;
use App\Models\Proyek;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnggotaProyek>
 */
class AnggotaProyekFactory extends Factory
{
    protected $model = AnggotaProyek::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyek_id' => Proyek::factory(),
            'nama' => fake()->name(),
            'peran' => fake()->randomElement(['Project Manager', 'Programmer', 'Tester', 'Analis Sistem']),
            'email' => fake()->safeEmail(),
            'telepon' => fake()->phoneNumber(),
            'biaya_harian' => fake()->numberBetween(1, 10) * 50000,
        ];
    }
}
