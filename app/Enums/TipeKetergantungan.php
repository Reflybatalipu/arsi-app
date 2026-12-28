<?php

namespace App\Enums;

enum TipeKetergantungan: string
{
    case FinishStart = 'FS';

    case StartStart = 'SS';

    case FinishFinish = 'FF';

    case StartFinish = 'SF';

    /**
     * Label yang ditampilkan di UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::FinishStart => 'Finish-Start',
            self::StartStart => 'Start-Start',
            self::FinishFinish => 'Finish-Finish',
            self::StartFinish => 'Start-Finish',
        };
    }

    /**
     * Penjelasan singkat untuk membantu pengguna memilih tipe.
     */
    public function deskripsi(): string
    {
        return match ($this) {
            self::FinishStart => 'Penerus mulai setelah pendahulu selesai',
            self::StartStart => 'Penerus mulai bersamaan dengan pendahulu (bisa pakai jeda)',
            self::FinishFinish => 'Penerus selesai bersamaan dengan pendahulu',
            self::StartFinish => 'Penerus selesai setelah pendahulu mulai',
        };
    }
}
