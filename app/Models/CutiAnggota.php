<?php

namespace App\Models;

use Database\Factories\CutiAnggotaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['anggota_proyek_id', 'tanggal_mulai', 'tanggal_selesai', 'keterangan'])]
class CutiAnggota extends Model
{
    /** @use HasFactory<CutiAnggotaFactory> */
    use HasFactory;

    protected $table = 'cuti_anggota';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    /**
     * @return BelongsTo<AnggotaProyek, $this>
     */
    public function anggota(): BelongsTo
    {
        return $this->belongsTo(AnggotaProyek::class, 'anggota_proyek_id');
    }
}
