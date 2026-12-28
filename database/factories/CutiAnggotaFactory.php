<?php

namespace Database\Factories;

use App\Models\AnggotaProyek;
use App\Models\CutiAnggota;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CutiAnggota>
 */
class CutiAnggotaFactory extends Factory
{
    protected $model = CutiAnggota::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'anggota_proyek_id' => AnggotaProyek::factory(),
            'tanggal_mulai' => '2026-01-12',
            'tanggal_selesai' => '2026-01-13',
            'keterangan' => fake()->sentence(2),
        ];
    }
}
