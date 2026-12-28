<?php

namespace App\Services;

use App\Models\HariLibur;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Kalender kerja proyek: menghitung hari kerja, hari libur, dan pemetaan
 * indeks hari kerja <-> tanggal.
 */
class KalenderKerja
{
    private Carbon $origin;

    /** @var Collection<int, HariLibur> */
    private Collection $hariLibur;

    /** @var array<int, int> */
    private array $hariKerja;

    /** @var array<int, Carbon> */
    private array $tanggalKerja = [];

    private int $dipindai = 0;

    /**
     * @param  array<int, int>  $hariKerja  ISO 8601 (1 = Senin ... 7 = Minggu)
     * @param  Collection<int, HariLibur>  $hariLibur
     */
    public function __construct(CarbonInterface $tanggalMulai, array $hariKerja, Collection $hariLibur)
    {
        $this->hariKerja = collect($hariKerja)
            ->map(fn ($hari) => (int) $hari)
            ->filter(fn (int $hari) => $hari >= 1 && $hari <= 7)
            ->unique()
            ->sort()
            ->values()
            ->all() ?: [1, 2, 3, 4, 5];

        $this->hariLibur = $hariLibur;
        $this->origin = $this->hariKerjaBerikutnya(Carbon::parse($tanggalMulai)->startOfDay());
    }

    /**
     * Hari kerja pertama pada atau setelah tanggal mulai proyek.
     */
    public function origin(): Carbon
    {
        return $this->origin->copy();
    }

    public function isHariKerja(CarbonInterface $tanggal): bool
    {
        $tanggal = Carbon::parse($tanggal)->startOfDay();

        if (! in_array($tanggal->dayOfWeekIso, $this->hariKerja, true)) {
            return false;
        }

        return $this->namaHariLibur($tanggal) === null;
    }

    public function hariKerjaBerikutnya(CarbonInterface $tanggal): Carbon
    {
        $kursor = Carbon::parse($tanggal)->startOfDay();

        while (! $this->isHariKerja($kursor)) {
            $kursor->addDay();
        }

        return $kursor;
    }

    /**
     * Nama hari libur yang berlaku pada tanggal tersebut, bila ada.
     */
    public function namaHariLibur(CarbonInterface $tanggal): ?string
    {
        $tanggal = Carbon::parse($tanggal)->startOfDay();

        foreach ($this->hariLibur as $libur) {
            if ($libur->berlakuPada($tanggal)) {
                return $libur->nama;
            }
        }

        return null;
    }

    /**
     * Indeks hari kerja (mulai 0 dari origin) untuk tanggal tertentu.
     * Tanggal non-hari-kerja dipetakan ke hari kerja berikutnya.
     */
    public function indeksDari(CarbonInterface $tanggal): int
    {
        $tanggal = Carbon::parse($tanggal)->startOfDay();

        if ($tanggal->lte($this->origin)) {
            return 0;
        }

        $hitung = 0;
        $kursor = $this->origin->copy();

        while ($kursor->lt($tanggal)) {
            if ($this->isHariKerja($kursor)) {
                $hitung++;
            }
            $kursor->addDay();
        }

        return $hitung;
    }

    /**
     * Tanggal hari kerja ke-indeks (indeks 0 = origin).
     */
    public function tanggalDari(int $indeks): Carbon
    {
        $indeks = max(0, $indeks);

        while (count($this->tanggalKerja) <= $indeks) {
            $kandidat = $this->origin->copy()->addDays($this->dipindai);

            if ($this->isHariKerja($kandidat)) {
                $this->tanggalKerja[] = $kandidat->copy();
            }

            $this->dipindai++;
        }

        return $this->tanggalKerja[$indeks]->copy();
    }
}
