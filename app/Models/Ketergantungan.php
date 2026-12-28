<?php

namespace App\Models;

use App\Enums\TipeKetergantungan;
use Database\Factories\KetergantunganFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['proyek_id', 'pendahulu_id', 'penerus_id', 'tipe', 'jeda'])]
class Ketergantungan extends Model
{
    /** @use HasFactory<KetergantunganFactory> */
    use HasFactory;

    protected $table = 'ketergantungan';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe' => TipeKetergantungan::class,
            'jeda' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Proyek, $this>
     */
    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    /**
     * Tugas pendahulu.
     *
     * @return BelongsTo<TugasProyek, $this>
     */
    public function pendahulu(): BelongsTo
    {
        return $this->belongsTo(TugasProyek::class, 'pendahulu_id');
    }

    /**
     * Tugas penerus.
     *
     * @return BelongsTo<TugasProyek, $this>
     */
    public function penerus(): BelongsTo
    {
        return $this->belongsTo(TugasProyek::class, 'penerus_id');
    }
}
