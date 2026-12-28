<?php

namespace Database\Factories;

use App\Enums\TipeKetergantungan;
use App\Models\Ketergantungan;
use App\Models\Proyek;
use App\Models\TugasProyek;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ketergantungan>
 */
class KetergantunganFactory extends Factory
{
    protected $model = Ketergantungan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyek_id' => Proyek::factory(),
            'pendahulu_id' => TugasProyek::factory(),
            'penerus_id' => TugasProyek::factory(),
            'tipe' => TipeKetergantungan::FinishStart,
            'jeda' => 0,
        ];
    }
}
