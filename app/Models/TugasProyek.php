<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\StatusTugasProyek;
use Database\Factories\TugasProyekFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['proyek_id', 'induk_id', 'nama', 'deskripsi', 'mulai', 'durasi', 'prioritas', 'status', 'progres', 'warna'])]
class TugasProyek extends Model
{
    /** @use HasFactory<TugasProyekFactory> */
    use HasFactory;

    protected $table = 'tugas_proyek';

    /**
     * Warna bar bawaan pada Gantt.
     */
    public const WARNA_BAWAAN = '#0067c0';

    /**
     * @var array<string, int|string>
     */
    protected $attributes = [
        'status' => 'belum',
        'progres' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mulai' => 'date',
            'durasi' => 'integer',
            'prioritas' => Priority::class,
            'status' => StatusTugasProyek::class,
            'progres' => 'integer',
        ];
    }

    /**
     * Proyek pemilik tugas.
     *
     * @return BelongsTo<Proyek, $this>
     */
    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class);
    }

    /**
     * Tugas induk bila tugas ini merupakan sub-tugas.
     *
     * @return BelongsTo<TugasProyek, $this>
     */
    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'induk_id');
    }

    /**
     * Sub-tugas langsung dari tugas ini.
     *
     * @return HasMany<TugasProyek, $this>
     */
    public function anakan(): HasMany
    {
        return $this->hasMany(self::class, 'induk_id');
    }

    /**
     * Ketergantungan yang menjadikan tugas ini penerus.
     *
     * @return HasMany<Ketergantungan, $this>
     */
    public function ketergantunganMasuk(): HasMany
    {
        return $this->hasMany(Ketergantungan::class, 'penerus_id');
    }

    /**
     * Ketergantungan yang menjadikan tugas ini pendahulu.
     *
     * @return HasMany<Ketergantungan, $this>
     */
    public function ketergantunganKeluar(): HasMany
    {
        return $this->hasMany(Ketergantungan::class, 'pendahulu_id');
    }

    /**
     * Anggota tim yang ditugaskan pada tugas ini.
     *
     * @return BelongsToMany<AnggotaProyek, $this>
     */
    public function anggota(): BelongsToMany
    {
        return $this->belongsToMany(AnggotaProyek::class, 'penugasan', 'tugas_proyek_id', 'anggota_proyek_id')
            ->withPivot('peran')
            ->withTimestamps();
    }

    public function adalahRingkasan(): bool
    {
        return $this->anakan()->exists();
    }

    /**
     * Selaraskan pasangan status dan persentase progres (0-100).
     *
     * @return array{status: string, progres: int}
     */
    public static function selaraskanStatusProgres(?string $status, ?int $progres): array
    {
        $nilaiStatus = $status ?: StatusTugasProyek::BelumMulai->value;

        if ($nilaiStatus === StatusTugasProyek::Selesai->value || ($progres !== null && $progres >= 100)) {
            return ['status' => StatusTugasProyek::Selesai->value, 'progres' => 100];
        }

        if ($progres !== null && $progres > 0) {
            return ['status' => StatusTugasProyek::Dikerjakan->value, 'progres' => $progres];
        }

        if ($nilaiStatus === StatusTugasProyek::Dikerjakan->value) {
            return ['status' => StatusTugasProyek::Dikerjakan->value, 'progres' => $progres ?? 0];
        }

        return ['status' => StatusTugasProyek::BelumMulai->value, 'progres' => 0];
    }

    /**
     * Estimasi biaya tugas berdasarkan tarif harian anggota yang ditugaskan.
     */
    public function hitungBiaya(int $durasiHariKerja): float
    {
        $hari = max(0, $durasiHariKerja);

        return round(
            (float) $this->anggota->sum(fn (AnggotaProyek $anggota) => ((float) ($anggota->biaya_harian ?? 0)) * $hari),
            2,
        );
    }
}
