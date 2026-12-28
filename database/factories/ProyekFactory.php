<?php

namespace Database\Factories;

use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Proyek>
 */
class ProyekFactory extends Factory
{
    protected $model = Proyek::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nama' => 'Proyek '.fake()->words(3, true),
            'organisasi' => fake()->company(),
            'deskripsi' => fake()->paragraph(),
            'tanggal_mulai' => '2026-01-05',
            'tanggal_selesai' => null,
            'hari_kerja' => [1, 2, 3, 4, 5],
        ];
    }
}
