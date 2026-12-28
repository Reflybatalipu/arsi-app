<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ProyekFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'nama', 'organisasi', 'kelas', 'deskripsi', 'tanggal_mulai', 'tanggal_selesai', 'hari_kerja'])]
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

    public function adalahAnggota(User $user): bool
    {
        if ($this->relationLoaded('anggota')) {
            return $this->anggota->contains(fn (AnggotaProyek $anggota) => (int) $anggota->user_id === $user->id);
        }

        return $this->anggota()->where('user_id', $user->id)->exists();
    }

    public function bisaDilihatOleh(User $user): bool
    {
        if ($this->kelas === null || (int) $this->user_id === $user->id) {
            return true;
        }

        if ($user->kelas !== null && mb_strtolower($this->kelas) === mb_strtolower($user->kelas)) {
            return true;
        }

        return $this->adalahAnggota($user);
    }

    /**
     * Proyek yang boleh dilihat pengguna (umum, sekelas, pemilik, atau kolaborator).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUntukPengguna(Builder $query, User $user): Builder
    {
        $kelas = $user->kelas !== null ? mb_strtolower($user->kelas) : null;

        return $query->where(function (Builder $q) use ($user, $kelas) {
            $q->whereNull('kelas')
                ->orWhere('user_id', $user->id)
                ->orWhereHas('anggota', fn (Builder $a) => $a->where('user_id', $user->id))
                ->when($kelas !== null, fn (Builder $sub) => $sub->orWhereRaw('LOWER(kelas) = ?', [$kelas]));
        });
    }

    /**
     * Proyek milik pengguna atau tempat pengguna terdaftar sebagai anggota kolaborator.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeDikelolaAtauDiikuti(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhereHas('anggota', fn (Builder $a) => $a->where('user_id', $user->id));
        });
    }
}
