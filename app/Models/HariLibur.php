<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\HariLiburFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['proyek_id', 'nama', 'tanggal', 'berulang'])]
class HariLibur extends Model
{
    /** @use HasFactory<HariLiburFactory> */
    use HasFactory;

    protected $table = 'hari_libur';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'berulang' => 'boolean',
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
     * Apakah hari libur ini berlaku pada tanggal tertentu.
     */
    public function berlakuPada(CarbonInterface $tanggal): bool
    {
        if ($this->berulang) {
            return $tanggal->month === $this->tanggal->month
                && $tanggal->day === $this->tanggal->day;
        }

        return $tanggal->isSameDay($this->tanggal);
    }
}
