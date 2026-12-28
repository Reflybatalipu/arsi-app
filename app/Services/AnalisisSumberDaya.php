<?php

namespace App\Services;

use App\Models\AnggotaProyek;
use App\Models\CutiAnggota;
use App\Models\Proyek;
use App\Models\TugasProyek;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Mendeteksi bentrok beban kerja anggota:
 * - dua tugas yang tanggalnya bertabrakan untuk orang yang sama;
 * - tugas yang jatuh pada rentang cuti pribadi anggota.
 */
class AnalisisSumberDaya
{
    /**
     * @param  array<string, mixed>  $hasil  Hasil PenjadwalProyek::hitung()
     * @return array{
     *     anggota: array<int, array{anggota: AnggotaProyek, penugasan: array<int, array{tugas: TugasProyek, mulai: Carbon, selesai: Carbon, peran: ?string, bentrok: bool}>, cuti: Collection<int, CutiAnggota>, bentrok: array<int, string>}>,
     *     bentrok: array<int, array{anggota: AnggotaProyek, pesan: string}>,
     *     jumlah_bentrok: int
     * }
     */
    public function analisis(Proyek $proyek, array $hasil): array
    {
        $daftarAnggota = $proyek->anggota()->with(['cuti', 'tugas'])->orderBy('nama')->get();
        $hasilAnggota = [];
        $semuaBentrok = [];

        foreach ($daftarAnggota as $anggota) {
            $tugasTerjadwal = $anggota->tugas
                ->filter(fn ($tugas) => isset($hasil['tugas'][$tugas->id]))
                ->values();

            $bentrokTugas = [];
            $pesan = [];

            // Tugas saling bertabrakan untuk anggota yang sama.
            for ($i = 0; $i < $tugasTerjadwal->count(); $i++) {
                for ($j = $i + 1; $j < $tugasTerjadwal->count(); $j++) {
                    $a = $tugasTerjadwal[$i];
                    $b = $tugasTerjadwal[$j];
                    $jadwalA = $hasil['tugas'][$a->id];
                    $jadwalB = $hasil['tugas'][$b->id];

                    if ($jadwalA['mulai']->lte($jadwalB['selesai']) && $jadwalB['mulai']->lte($jadwalA['selesai'])) {
                        $bentrokTugas[$a->id] = true;
                        $bentrokTugas[$b->id] = true;

                        $pesan[] = sprintf(
                            '%s bentrok: "%s" (%s–%s) dan "%s" (%s–%s) berjalan bersamaan.',
                            $anggota->nama,
                            $a->nama,
                            $jadwalA['mulai']->isoFormat('D MMM Y'),
                            $jadwalA['selesai']->isoFormat('D MMM Y'),
                            $b->nama,
                            $jadwalB['mulai']->isoFormat('D MMM Y'),
                            $jadwalB['selesai']->isoFormat('D MMM Y'),
                        );
                    }
                }
            }

            // Tugas yang beririsan dengan cuti pribadi.
            foreach ($tugasTerjadwal as $tugas) {
                $jadwal = $hasil['tugas'][$tugas->id];

                foreach ($anggota->cuti as $cuti) {
                    if ($jadwal['mulai']->lte($cuti->tanggal_selesai) && $cuti->tanggal_mulai->lte($jadwal['selesai'])) {
                        $bentrokTugas[$tugas->id] = true;

                        $pesan[] = sprintf(
                            '%s cuti %s–%s, tetapi ditugaskan pada "%s" (%s–%s).',
                            $anggota->nama,
                            $cuti->tanggal_mulai->isoFormat('D MMM Y'),
                            $cuti->tanggal_selesai->isoFormat('D MMM Y'),
                            $tugas->nama,
                            $jadwal['mulai']->isoFormat('D MMM Y'),
                            $jadwal['selesai']->isoFormat('D MMM Y'),
                        );
                    }
                }
            }

            $penugasan = $tugasTerjadwal->map(function ($tugas) use ($hasil, $bentrokTugas) {
                $jadwal = $hasil['tugas'][$tugas->id];

                return [
                    'tugas' => $tugas,
                    'mulai' => $jadwal['mulai'],
                    'selesai' => $jadwal['selesai'],
                    'peran' => $tugas->pivot?->peran,
                    'bentrok' => isset($bentrokTugas[$tugas->id]),
                ];
            })->all();

            foreach ($pesan as $teks) {
                $semuaBentrok[] = ['anggota' => $anggota, 'pesan' => $teks];
            }

            $hasilAnggota[] = [
                'anggota' => $anggota,
                'penugasan' => $penugasan,
                'cuti' => $anggota->cuti->sortBy('tanggal_mulai')->values(),
                'bentrok' => $pesan,
            ];
        }

        return [
            'anggota' => $hasilAnggota,
            'bentrok' => $semuaBentrok,
            'jumlah_bentrok' => count($semuaBentrok),
        ];
    }
}
