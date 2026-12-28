<?php

namespace App\Services;

use App\Models\AnggotaProyek;
use App\Models\CutiAnggota;
use App\Models\Proyek;
use App\Models\TugasProyek;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Mendeteksi bentrok beban kerja anggota sekaligus merekap estimasi biaya:
 * - dua tugas yang tanggalnya bertabrakan untuk orang yang sama;
 * - tugas yang jatuh pada rentang cuti pribadi anggota;
 * - biaya per tugas, subtotal per anggota, dan total estimasi anggaran proyek.
 */
class AnalisisSumberDaya
{
    /**
     * @param  array<string, mixed>  $hasil  Hasil PenjadwalProyek::hitung()
     * @return array{
     *     anggota: array<int, array{anggota: AnggotaProyek, penugasan: array<int, array{tugas: TugasProyek, mulai: Carbon, selesai: Carbon, durasi: int, biaya: float, peran: ?string, bentrok: bool}>, cuti: Collection<int, CutiAnggota>, bentrok: array<int, string>, total_hari_kerja: int, total_biaya: float}>,
     *     bentrok: array<int, array{anggota: AnggotaProyek, pesan: string}>,
     *     jumlah_bentrok: int,
     *     biaya_tugas: array<int, float>,
     *     total_biaya: float,
     *     total_hari_orang: int
     * }
     */
    public function analisis(Proyek $proyek, array $hasil): array
    {
        $daftarAnggota = $proyek->anggota()->with(['user:id,name,email,kelas', 'cuti', 'tugas'])->orderBy('nama')->get();
        $hasilAnggota = [];
        $semuaBentrok = [];
        $biayaTugas = [];
        $totalBiayaProyek = 0.0;
        $totalHariOrang = 0;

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

            $tarifHarian = (float) ($anggota->biaya_harian ?? 0);
            $hariAnggota = 0;
            $biayaAnggota = 0.0;

            $penugasan = $tugasTerjadwal->map(function ($tugas) use ($hasil, $bentrokTugas, $tarifHarian, &$biayaTugas, &$hariAnggota, &$biayaAnggota) {
                $jadwal = $hasil['tugas'][$tugas->id];
                $durasi = max(0, (int) ($jadwal['durasi'] ?? 0));
                $biaya = round($tarifHarian * $durasi, 2);

                $hariAnggota += $durasi;
                $biayaAnggota += $biaya;
                $biayaTugas[$tugas->id] = round(($biayaTugas[$tugas->id] ?? 0.0) + $biaya, 2);

                return [
                    'tugas' => $tugas,
                    'mulai' => $jadwal['mulai'],
                    'selesai' => $jadwal['selesai'],
                    'durasi' => $durasi,
                    'biaya' => $biaya,
                    'peran' => $tugas->pivot?->peran,
                    'bentrok' => isset($bentrokTugas[$tugas->id]),
                ];
            })->all();

            $totalHariOrang += $hariAnggota;
            $totalBiayaProyek += $biayaAnggota;

            foreach ($pesan as $teks) {
                $semuaBentrok[] = ['anggota' => $anggota, 'pesan' => $teks];
            }

            $hasilAnggota[] = [
                'anggota' => $anggota,
                'penugasan' => $penugasan,
                'cuti' => $anggota->cuti->sortBy('tanggal_mulai')->values(),
                'bentrok' => $pesan,
                'total_hari_kerja' => $hariAnggota,
                'total_biaya' => round($biayaAnggota, 2),
            ];
        }

        return [
            'anggota' => $hasilAnggota,
            'bentrok' => $semuaBentrok,
            'jumlah_bentrok' => count($semuaBentrok),
            'biaya_tugas' => $biayaTugas,
            'total_biaya' => round($totalBiayaProyek, 2),
            'total_hari_orang' => $totalHariOrang,
        ];
    }
}
