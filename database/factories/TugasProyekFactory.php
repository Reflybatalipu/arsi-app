<?php

namespace Database\Factories;

use App\Enums\Priority;
use App\Enums\StatusTugasProyek;
use App\Models\Proyek;
use App\Models\TugasProyek;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TugasProyek>
 */
class TugasProyekFactory extends Factory
{
    protected $model = TugasProyek::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyek_id' => Proyek::factory(),
            'induk_id' => null,
            'nama' => fake()->words(3, true),
            'deskripsi' => null,
            'mulai' => null,
            'durasi' => fake()->numberBetween(1, 5),
            'prioritas' => Priority::Medium,
            'status' => StatusTugasProyek::BelumMulai,
            'progres' => 0,
            'warna' => TugasProyek::WARNA_BAWAAN,
        ];
    }
}
