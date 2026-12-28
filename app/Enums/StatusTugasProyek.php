<?php

namespace App\Enums;

enum StatusTugasProyek: string
{
    case BelumMulai = 'belum';

    case Dikerjakan = 'dikerjakan';

    case Selesai = 'selesai';

    /**
     * Label yang ditampilkan di UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::BelumMulai => 'Belum Mulai',
            self::Dikerjakan => 'Dikerjakan',
            self::Selesai => 'Selesai',
        };
    }
}
