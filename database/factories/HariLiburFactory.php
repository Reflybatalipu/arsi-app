<?php

namespace Database\Factories;

use App\Models\HariLibur;
use App\Models\Proyek;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HariLibur>
 */
class HariLiburFactory extends Factory
{
    protected $model = HariLibur::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyek_id' => Proyek::factory(),
            'nama' => fake()->randomElement(['Tahun Baru', 'Hari Kemerdekaan', 'Hari Libur Kampus']),
            'tanggal' => '2026-01-01',
            'berulang' => false,
        ];
    }
}
