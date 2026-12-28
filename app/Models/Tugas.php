<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\TugasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['user_id', 'judul', 'mata_kuliah', 'dosen', 'kelas', 'deskripsi', 'tenggat'])]
class Tugas extends Model
{
    /** @use HasFactory<TugasFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenggat' => 'date',
        ];
    }

    /**
     * Ketua tingkat yang menginput tugas ini.
     *
     * @return BelongsTo<User>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mahasiswa yang sudah menyelesaikan tugas ini.
     *
     * @return BelongsToMany<User>
     */
    public function diselesaikanOleh(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tugas_selesai')->withTimestamps();
    }

    public function isTenggatLewat(): bool
    {
        return $this->tenggat !== null && $this->tenggat->isPast();
    }

    /**
     * Waktu batas efektif: akhir hari dari tanggal tenggat (23:59:59).
     */
    public function deadlineAt(): ?CarbonInterface
    {
        return $this->tenggat?->copy()->endOfDay();
    }

    /**
     * Batasi tugas sesuai kelas pengguna (tugas tanpa kelas berlaku umum).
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
                ->when($kelas !== null, fn (Builder $sub) => $sub->orWhereRaw('LOWER(kelas) = ?', [$kelas]));
        });
    }

    public function bisaDiaksesOleh(User $user): bool
    {
        if ($this->kelas === null || (int) $this->user_id === $user->id) {
            return true;
        }

        return $user->kelas !== null
            && mb_strtolower($this->kelas) === mb_strtolower($user->kelas);
    }
}
