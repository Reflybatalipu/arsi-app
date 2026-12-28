<?php

namespace App\Models;

use Database\Factories\AnggotaProyekFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['proyek_id', 'user_id', 'nama', 'peran', 'email', 'telepon', 'biaya_harian'])]
class AnggotaProyek extends Model
{
    /** @use HasFactory<AnggotaProyekFactory> */
    use HasFactory;

    protected $table = 'anggota_proyek';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'biaya_harian' => 'decimal:2',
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
     * Akun pengguna terdaftar yang terhubung ke anggota ini, bila ada.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Cuti/hari libur pribadi anggota.
     *
     * @return HasMany<CutiAnggota, $this>
     */
    public function cuti(): HasMany
    {
        return $this->hasMany(CutiAnggota::class);
    }

    /**
     * Tugas proyek yang ditugaskan kepada anggota ini.
     *
     * @return BelongsToMany<TugasProyek, $this>
     */
    public function tugas(): BelongsToMany
    {
        return $this->belongsToMany(TugasProyek::class, 'penugasan', 'anggota_proyek_id', 'tugas_proyek_id')
            ->withPivot('peran')
            ->withTimestamps();
    }
}
