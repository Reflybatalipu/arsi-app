<?php

namespace App\Services;

use App\Enums\StatusTugasProyek;
use App\Enums\TipeKetergantungan;
use App\Models\Proyek;
use App\Models\TugasProyek;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Mesin penjadwalan proyek:
 * - Forward pass: menghitung tanggal mulai/selesai tiap tugas mengikuti
 *   kalender kerja, predecessor (FS/SS/FF/SF + jeda), dan roll-up sub-tugas.
 * - Backward pass: menghitung total float dan menandai jalur kritis.
 * - Timeline: daftar hari kalender proyek untuk Gantt & resource chart.
 */
class PenjadwalProyek
{
    /**
     * Hitung jadwal proyek tanpa menyimpan perubahan.
     *
     * @return array{
     *     siklik: bool,
     *     mulai: Carbon,
     *     selesai: Carbon,
     *     durasi_hari_kerja: int,
     *     progres: int,
     *     tugas_selesai: int,
     *     tugas_daun: int,
     *     tugas: array<int, array{mulai: Carbon, selesai: Carbon, mulai_idx: int, selesai_idx: int, durasi: int, float: int, kritis: bool, wbs: string, level: int, ringkasan: bool, progres: int, status: StatusTugasProyek}>,
     *     urutan: array<int, array{id: int, wbs: string, level: int}>,
     *     hari: array<int, array{tanggal: Carbon, kerja: bool, libur: ?string}>
     * }
     */
    public function hitung(Proyek $proyek): array
    {
        $daftarTugas = $proyek->tugasProyek()->get()->keyBy('id');
        $daftarDep = $proyek->ketergantungan()->get();
        $daftarLibur = $proyek->hariLibur()->get();
        $kalender = new KalenderKerja($proyek->tanggal_mulai, $proyek->hariKerja(), $daftarLibur);

        $idTugas = $daftarTugas->keys()->map(fn ($id) => (int) $id)->values()->all();

        if ($idTugas === []) {
            return $this->hasilKosong($proyek, $kalender);
        }

        $anak = [];
        $indukEfektif = [];

        foreach ($idTugas as $id) {
            $anak[$id] = [];
        }

        foreach ($daftarTugas as $id => $tugas) {
            $id = (int) $id;
            $induk = $tugas->induk_id !== null ? (int) $tugas->induk_id : null;

            if ($induk !== null && $induk !== $id && isset($daftarTugas[$induk])) {
                $anak[$induk][] = $id;
                $indukEfektif[$id] = $induk;
            }
        }

        $dependensi = $daftarDep->filter(function ($dep) use ($daftarTugas) {
            return $dep->pendahulu_id !== $dep->penerus_id
                && isset($daftarTugas[$dep->pendahulu_id])
                && isset($daftarTugas[$dep->penerus_id]);
        });

        $depMasuk = [];
        $depKeluar = [];

        foreach ($dependensi as $dep) {
            $depMasuk[(int) $dep->penerus_id][] = $dep;
            $depKeluar[(int) $dep->pendahulu_id][] = $dep;
        }

        if ($this->terdapatSiklus($idTugas, $dependensi, $anak)) {
            return $this->hasilSiklik($proyek, $kalender, $daftarTugas);
        }

        $durasi = [];
        $mulaiManual = [];

        foreach ($daftarTugas as $id => $tugas) {
            $id = (int) $id;
            $durasi[$id] = max(1, (int) $tugas->durasi);

            if ($tugas->mulai !== null) {
                $mulaiManual[$id] = $kalender->indeksDari($tugas->mulai);
            }
        }

        $es = [];
        $ef = [];

        foreach ($idTugas as $id) {
            $punyaAnak = $anak[$id] !== [];

            if ($punyaAnak) {
                $es[$id] = 0;
                $ef[$id] = 0;
            } else {
                $es[$id] = $mulaiManual[$id] ?? 0;
                $ef[$id] = $es[$id] + $durasi[$id] - 1;
            }
        }

        $batasIterasi = max(100, count($idTugas) * (count($dependensi) + 5) * 4);

        // Forward pass (monoton naik) sampai stabil.
        for ($iterasi = 0; $iterasi < $batasIterasi; $iterasi++) {
            $berubah = false;

            foreach ($idTugas as $id) {
                if ($anak[$id] !== []) {
                    $minEs = PHP_INT_MAX;
                    $maxEf = PHP_INT_MIN;

                    foreach ($anak[$id] as $anakId) {
                        $minEs = min($minEs, $es[$anakId]);
                        $maxEf = max($maxEf, $ef[$anakId]);
                    }

                    $baruEs = $minEs;
                    $baruEf = $maxEf;

                    foreach ($depMasuk[$id] ?? [] as $dep) {
                        $p = (int) $dep->pendahulu_id;
                        $jeda = (int) $dep->jeda;

                        [$batasMulai, $batasSelesai] = match ($dep->tipe) {
                            TipeKetergantungan::FinishStart => [$ef[$p] + 1 + $jeda, null],
                            TipeKetergantungan::StartStart => [$es[$p] + $jeda, null],
                            TipeKetergantungan::FinishFinish => [null, $ef[$p] + $jeda],
                            TipeKetergantungan::StartFinish => [null, $es[$p] + $jeda],
                        };

                        if ($batasMulai !== null) {
                            $baruEs = max($baruEs, $batasMulai);
                        }

                        if ($batasSelesai !== null) {
                            $baruEf = max($baruEf, $batasSelesai);
                        }
                    }

                    $baruEs = max(0, $baruEs);
                    $baruEf = max($baruEs, $baruEf);
                } else {
                    $d = $durasi[$id];
                    $mulai = $mulaiManual[$id] ?? 0;

                    foreach ($depMasuk[$id] ?? [] as $dep) {
                        $p = (int) $dep->pendahulu_id;
                        $jeda = (int) $dep->jeda;

                        $syarat = match ($dep->tipe) {
                            TipeKetergantungan::FinishStart => $ef[$p] + 1 + $jeda,
                            TipeKetergantungan::StartStart => $es[$p] + $jeda,
                            TipeKetergantungan::FinishFinish => $ef[$p] + $jeda - $d + 1,
                            TipeKetergantungan::StartFinish => $es[$p] + $jeda - $d + 1,
                        };

                        $mulai = max($mulai, $syarat);
                    }

                    $baruEs = max(0, $mulai);
                    $baruEf = $baruEs + $d - 1;
                }

                if ($baruEs !== $es[$id] || $baruEf !== $ef[$id]) {
                    $es[$id] = $baruEs;
                    $ef[$id] = $baruEf;
                    $berubah = true;
                }
            }

            if (! $berubah) {
                break;
            }
        }

        $proyekAkhir = max($ef);
        $durasiProyek = $proyekAkhir + 1;

        // Backward pass untuk total float.
        $ls = [];
        $lf = [];

        foreach ($idTugas as $id) {
            $lf[$id] = $proyekAkhir;

            if ($anak[$id] === []) {
                $ls[$id] = $proyekAkhir - $durasi[$id] + 1;
            } else {
                $ls[$id] = $proyekAkhir;
            }
        }

        for ($iterasi = 0; $iterasi < $batasIterasi; $iterasi++) {
            $berubah = false;

            foreach ($idTugas as $id) {
                if ($anak[$id] !== []) {
                    continue;
                }

                $batasLf = $proyekAkhir;
                $d = $durasi[$id];

                foreach ($depKeluar[$id] ?? [] as $dep) {
                    $s = (int) $dep->penerus_id;
                    $jeda = (int) $dep->jeda;

                    $kandidat = match ($dep->tipe) {
                        TipeKetergantungan::FinishStart => $ls[$s] - 1 - $jeda,
                        TipeKetergantungan::StartStart => $ls[$s] - $jeda + $d - 1,
                        TipeKetergantungan::FinishFinish => $lf[$s] - $jeda,
                        TipeKetergantungan::StartFinish => $lf[$s] - $jeda + $d - 1,
                    };

                    $batasLf = min($batasLf, $kandidat);
                }

                $baruLf = max($ef[$id], min($lf[$id], $batasLf, $proyekAkhir));
                $baruLs = $baruLf - $d + 1;

                if ($baruLs < $es[$id]) {
                    $baruLs = $es[$id];
                    $baruLf = $baruLs + $d - 1;
                }

                if ($baruLf !== $lf[$id] || $baruLs !== $ls[$id]) {
                    $lf[$id] = $baruLf;
                    $ls[$id] = $baruLs;
                    $berubah = true;
                }
            }

            foreach ($idTugas as $id) {
                if ($anak[$id] === []) {
                    continue;
                }

                $minLs = PHP_INT_MAX;
                $maxLf = PHP_INT_MIN;

                foreach ($anak[$id] as $anakId) {
                    $minLs = min($minLs, $ls[$anakId]);
                    $maxLf = max($maxLf, $lf[$anakId]);
                }

                if ($minLs !== $ls[$id] || $maxLf !== $lf[$id]) {
                    $ls[$id] = $minLs;
                    $lf[$id] = $maxLf;
                    $berubah = true;
                }
            }

            if (! $berubah) {
                break;
            }
        }

        $float = [];

        $hitungFloat = function (int $id) use (&$hitungFloat, &$float, $anak, $es, $ls): int {
            if (isset($float[$id])) {
                return $float[$id];
            }

            if ($anak[$id] === []) {
                return $float[$id] = $ls[$id] - $es[$id];
            }

            $min = PHP_INT_MAX;

            foreach ($anak[$id] as $anakId) {
                $min = min($min, $hitungFloat($anakId));
            }

            return $float[$id] = $min;
        };

        foreach ($idTugas as $id) {
            $hitungFloat($id);
        }

        [$urutan, $petaWbs, $petaLevel] = $this->susunUrutan($idTugas, $anak, $indukEfektif, $es);

        $progresMap = [];
        $statusMap = [];

        $hitungProgres = function (int $id) use (&$hitungProgres, &$progresMap, &$statusMap, $anak, $daftarTugas, $es, $ef): void {
            if (isset($progresMap[$id])) {
                return;
            }

            if ($anak[$id] === []) {
                $model = $daftarTugas[$id];
                $status = $model->status instanceof StatusTugasProyek
                    ? $model->status
                    : (StatusTugasProyek::tryFrom((string) $model->status) ?? StatusTugasProyek::BelumMulai);

                $progresMap[$id] = $status === StatusTugasProyek::Selesai
                    ? 100
                    : max(0, min(100, (int) $model->progres));
                $statusMap[$id] = $progresMap[$id] >= 100 ? StatusTugasProyek::Selesai : $status;

                return;
            }

            $bobot = 0;
            $totalDurasiAnak = 0;
            $semuaSelesai = true;
            $semuaBelum = true;

            foreach ($anak[$id] as $anakId) {
                $hitungProgres($anakId);
                $durasiAnak = max(1, $ef[$anakId] - $es[$anakId] + 1);
                $bobot += $progresMap[$anakId] * $durasiAnak;
                $totalDurasiAnak += $durasiAnak;

                if ($statusMap[$anakId] !== StatusTugasProyek::Selesai) {
                    $semuaSelesai = false;
                }

                if ($statusMap[$anakId] !== StatusTugasProyek::BelumMulai || $progresMap[$anakId] > 0) {
                    $semuaBelum = false;
                }
            }

            $progresMap[$id] = $totalDurasiAnak > 0 ? (int) round($bobot / $totalDurasiAnak) : 0;
            $statusMap[$id] = $semuaSelesai
                ? StatusTugasProyek::Selesai
                : ($semuaBelum ? StatusTugasProyek::BelumMulai : StatusTugasProyek::Dikerjakan);
        };

        $bobotProyek = 0;
        $durasiDaunTotal = 0;
        $tugasDaunSelesai = 0;
        $tugasDaunTotal = 0;

        foreach ($idTugas as $id) {
            $hitungProgres($id);

            if ($anak[$id] === []) {
                $durasiDaun = max(1, $ef[$id] - $es[$id] + 1);
                $bobotProyek += $progresMap[$id] * $durasiDaun;
                $durasiDaunTotal += $durasiDaun;
                $tugasDaunTotal++;

                if ($statusMap[$id] === StatusTugasProyek::Selesai) {
                    $tugasDaunSelesai++;
                }
            }
        }

        $progresProyek = $durasiDaunTotal > 0 ? (int) round($bobotProyek / $durasiDaunTotal) : 0;

        $tugasHasil = [];

        foreach ($idTugas as $id) {
            $tugasHasil[$id] = [
                'mulai' => $kalender->tanggalDari($es[$id]),
                'selesai' => $kalender->tanggalDari($ef[$id]),
                'mulai_idx' => $es[$id],
                'selesai_idx' => $ef[$id],
                'durasi' => $ef[$id] - $es[$id] + 1,
                'float' => max(0, $float[$id]),
                'kritis' => $float[$id] <= 0,
                'wbs' => $petaWbs[$id],
                'level' => $petaLevel[$id],
                'ringkasan' => $anak[$id] !== [],
                'progres' => $progresMap[$id],
                'status' => $statusMap[$id],
            ];
        }

        $mulaiProyek = $kalender->origin();
        $selesaiProyek = $kalender->tanggalDari($proyekAkhir);

        return [
            'siklik' => false,
            'mulai' => $mulaiProyek,
            'selesai' => $selesaiProyek,
            'durasi_hari_kerja' => $durasiProyek,
            'progres' => $progresProyek,
            'tugas_selesai' => $tugasDaunSelesai,
            'tugas_daun' => $tugasDaunTotal,
            'tugas' => $tugasHasil,
            'urutan' => $urutan,
            'hari' => $this->susunHari($proyek, $kalender, $selesaiProyek),
        ];
    }

    /**
     * Hitung ulang jadwal dan sinkronkan tanggal selesai proyek.
     *
     * @return array<string, mixed>
     */
    public function sinkronkan(Proyek $proyek): array
    {
        $hasil = $this->hitung($proyek);

        if (! $hasil['siklik'] && $proyek->tugasProyek()->exists()) {
            $proyek->forceFill(['tanggal_selesai' => $hasil['selesai']->toDateString()])->save();
        }

        return $hasil;
    }

    private function terdapatSiklus(array $idTugas, Collection $dependensi, array $anak): bool
    {
        $derajat = array_fill_keys($idTugas, 0);
        $tetangga = array_fill_keys($idTugas, []);

        foreach ($dependensi as $dep) {
            $tetangga[(int) $dep->pendahulu_id][] = (int) $dep->penerus_id;
            $derajat[(int) $dep->penerus_id]++;
        }

        foreach ($anak as $id => $daftarAnak) {
            foreach ($daftarAnak as $anakId) {
                $tetangga[$anakId][] = (int) $id;
                $derajat[(int) $id]++;
            }
        }

        $antrean = [];

        foreach ($derajat as $id => $nilai) {
            if ($nilai === 0) {
                $antrean[] = $id;
            }
        }

        $diproses = 0;

        while ($antrean !== []) {
            $kini = array_shift($antrean);
            $diproses++;

            foreach ($tetangga[$kini] ?? [] as $berikut) {
                $derajat[$berikut]--;
                if ($derajat[$berikut] === 0) {
                    $antrean[] = $berikut;
                }
            }
        }

        return $diproses < count($idTugas);
    }

    /**
     * Susun urutan WBS (tugas induk lalu sub-tugasnya).
     *
     * @param  array<int, int>  $idTugas
     * @param  array<int, array<int, int>>  $anak
     * @param  array<int, int>  $indukEfektif
     * @param  array<int, int>  $es
     * @return array{0: array<int, array{id: int, wbs: string, level: int}>, 1: array<int, string>, 2: array<int, int>}
     */
    private function susunUrutan(array $idTugas, array $anak, array $indukEfektif, array $es): array
    {
        $urutan = [];
        $petaWbs = [];
        $petaLevel = [];
        $dikunjungi = [];

        $akar = array_values(array_filter($idTugas, fn (int $id) => ! isset($indukEfektif[$id])));
        usort($akar, fn (int $a, int $b) => [$es[$a], $a] <=> [$es[$b], $b]);

        $kunjungi = function (int $id, string $wbs, int $level) use (&$kunjungi, &$urutan, &$petaWbs, &$petaLevel, &$dikunjungi, $anak, $es): void {
            if (isset($dikunjungi[$id])) {
                return;
            }

            $dikunjungi[$id] = true;
            $petaWbs[$id] = $wbs;
            $petaLevel[$id] = $level;
            $urutan[] = ['id' => $id, 'wbs' => $wbs, 'level' => $level];

            $daftarAnak = $anak[$id] ?? [];
            usort($daftarAnak, fn (int $a, int $b) => [$es[$a], $a] <=> [$es[$b], $b]);

            foreach ($daftarAnak as $indeks => $anakId) {
                $kunjungi($anakId, $wbs.'.'.($indeks + 1), $level + 1);
            }
        };

        foreach ($akar as $indeks => $id) {
            $kunjungi($id, (string) ($indeks + 1), 0);
        }

        $sisa = array_values(array_filter($idTugas, fn (int $id) => ! isset($dikunjungi[$id])));
        usort($sisa, fn (int $a, int $b) => [$es[$a], $a] <=> [$es[$b], $b]);

        foreach ($sisa as $id) {
            $kunjungi($id, (string) (count($urutan) + 1), 0);
        }

        return [$urutan, $petaWbs, $petaLevel];
    }

    /**
     * Daftar hari kalender dari tanggal mulai proyek sampai selesai.
     *
     * @return array<int, array{tanggal: Carbon, kerja: bool, libur: ?string}>
     */
    private function susunHari(Proyek $proyek, KalenderKerja $kalender, Carbon $selesai): array
    {
        $hari = [];
        $kursor = Carbon::parse($proyek->tanggal_mulai)->startOfDay();
        $akhir = $selesai->copy()->startOfDay();

        while ($kursor->lte($akhir)) {
            $kerja = $kalender->isHariKerja($kursor);
            $namaLibur = $kalender->namaHariLibur($kursor);

            $libur = null;

            if (! $kerja) {
                $libur = $namaLibur ?? (! in_array($kursor->dayOfWeekIso, $proyek->hariKerja(), true) ? 'Akhir pekan' : 'Libur');
            }

            $hari[] = [
                'tanggal' => $kursor->copy(),
                'kerja' => $kerja,
                'libur' => $libur,
            ];

            $kursor->addDay();
        }

        return $hari;
    }

    /**
     * @return array{
     *     siklik: bool,
     *     mulai: Carbon,
     *     selesai: Carbon,
     *     durasi_hari_kerja: int,
     *     tugas: array<int, array<string, mixed>>,
     *     urutan: array<int, array{id: int, wbs: string, level: int}>,
     *     hari: array<int, array{tanggal: Carbon, kerja: bool, libur: ?string}>
     * }
     */
    private function hasilKosong(Proyek $proyek, KalenderKerja $kalender): array
    {
        $mulai = $kalender->origin();

        return [
            'siklik' => false,
            'mulai' => $mulai,
            'selesai' => $mulai,
            'durasi_hari_kerja' => 0,
            'progres' => 0,
            'tugas_selesai' => 0,
            'tugas_daun' => 0,
            'tugas' => [],
            'urutan' => [],
            'hari' => $this->susunHari($proyek, $kalender, $mulai),
        ];
    }

    /**
     * Hasil aman ketika data memiliki siklus (tidak bisa dijadwalkan).
     *
     * @param  Collection<int, TugasProyek>  $daftarTugas
     * @return array<string, mixed>
     */
    private function hasilSiklik(Proyek $proyek, KalenderKerja $kalender, Collection $daftarTugas): array
    {
        $mulai = $kalender->origin();
        $tugasHasil = [];
        $urutan = [];
        $nomor = 1;

        foreach ($daftarTugas->sortKeys() as $id => $tugas) {
            $id = (int) $id;
            $wbs = (string) $nomor++;

            $urutan[] = ['id' => $id, 'wbs' => $wbs, 'level' => 0];
            $tugasHasil[$id] = [
                'mulai' => $mulai->copy(),
                'selesai' => $mulai->copy(),
                'mulai_idx' => 0,
                'selesai_idx' => 0,
                'durasi' => 0,
                'float' => 0,
                'kritis' => false,
                'wbs' => $wbs,
                'level' => 0,
                'ringkasan' => false,
                'progres' => (int) $tugas->progres,
                'status' => $tugas->status instanceof StatusTugasProyek ? $tugas->status : StatusTugasProyek::BelumMulai,
            ];
        }

        return [
            'siklik' => true,
            'mulai' => $mulai,
            'selesai' => $mulai,
            'durasi_hari_kerja' => 0,
            'progres' => 0,
            'tugas_selesai' => 0,
            'tugas_daun' => 0,
            'tugas' => $tugasHasil,
            'urutan' => $urutan,
            'hari' => $this->susunHari($proyek, $kalender, $mulai),
        ];
    }
}
