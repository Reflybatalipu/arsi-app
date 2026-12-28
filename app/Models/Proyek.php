<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ProyekFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'nama', 'organisasi', 'deskripsi', 'tanggal_mulai', 'tanggal_selesai', 'hari_kerja'])]
class Proyek extends Model
{
    /** @use HasFactory<ProyekFactory> */
    use HasFactory;

    protected $table = 'proyek';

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
            'hari_kerja' => 'array',
        ];
    }

    /**
     * Pemilik proyek.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Tugas-tugas yang ada di dalam proyek.
     *
     * @return HasMany<TugasProyek, $this>
     */
    public function tugasProyek(): HasMany
    {
        return $this->hasMany(TugasProyek::class);
    }

    /**
     * Ketergantungan antar tugas proyek.
     *
     * @return HasMany<Ketergantungan, $this>
     */
    public function ketergantungan(): HasMany
    {
        return $this->hasMany(Ketergantungan::class);
    }

    /**
     * Anggota tim/resource proyek.
     *
     * @return HasMany<AnggotaProyek, $this>
     */
    public function anggota(): HasMany
    {
        return $this->hasMany(AnggotaProyek::class);
    }

    /**
     * Daftar hari libur proyek (one-off maupun berulang tahunan).
     *
     * @return HasMany<HariLibur, $this>
     */
    public function hariLibur(): HasMany
    {
        return $this->hasMany(HariLibur::class);
    }

    /**
     * Hari kerja aktif (ISO 8601: 1 = Senin ... 7 = Minggu).
     * Default Senin-Jumat bila belum diatur.
     *
     * @return array<int, int>
     */
    public function hariKerja(): array
    {
        $tersimpan = collect($this->hari_kerja ?? [])
            ->map(fn ($hari) => (int) $hari)
            ->filter(fn (int $hari) => $hari >= 1 && $hari <= 7)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return $tersimpan !== [] ? $tersimpan : [1, 2, 3, 4, 5];
    }

    public function adalahHariKerja(CarbonInterface $tanggal): bool
    {
        return in_array($tanggal->dayOfWeekIso, $this->hariKerja(), true);
    }
}
