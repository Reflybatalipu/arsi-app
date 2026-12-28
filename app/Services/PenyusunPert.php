<?php

namespace App\Services;

use App\Models\Proyek;

/**
 * Menyusun tata letak diagram jaringan PERT: node tugas ditempatkan
 * berdasarkan level (jalur ketergantungan terpanjang), panah menghubungkan
 * predecessor ke successor.
 */
class PenyusunPert
{
    public const LEBAR_NODE = 210;

    public const TINGGI_NODE = 76;

    public const JARAK_X = 270;

    public const JARAK_Y = 104;

    public const MARGIN = 24;

    /**
     * @param  array<string, mixed>  $hasil  Hasil PenjadwalProyek::hitung()
     * @return array{
     *     node: array<int, array<string, mixed>>,
     *     tepi: array<int, array<string, mixed>>,
     *     lebar: int,
     *     tinggi: int
     * }
     */
    public function susun(Proyek $proyek, array $hasil): array
    {
        $tugas = $proyek->tugasProyek()->get()->keyBy('id');
        $idTugas = $tugas->keys()->map(fn ($id) => (int) $id)->values()->all();

        if ($idTugas === []) {
            return ['node' => [], 'tepi' => [], 'lebar' => 0, 'tinggi' => 0];
        }

        $dependensi = $proyek->ketergantungan()->get()->filter(function ($dep) use ($tugas) {
            return $dep->pendahulu_id !== $dep->penerus_id
                && isset($tugas[$dep->pendahulu_id])
                && isset($tugas[$dep->penerus_id]);
        });

        $depKeluar = [];
        $derajat = array_fill_keys($idTugas, 0);

        foreach ($dependensi as $dep) {
            $depKeluar[(int) $dep->pendahulu_id][] = (int) $dep->penerus_id;
            $derajat[(int) $dep->penerus_id]++;
        }

        $antrean = [];

        foreach ($derajat as $id => $nilai) {
            if ($nilai === 0) {
                $antrean[] = $id;
            }
        }

        $urutanTopologi = [];

        while ($antrean !== []) {
            $kini = array_shift($antrean);
            $urutanTopologi[] = $kini;

            foreach ($depKeluar[$kini] ?? [] as $berikut) {
                $derajat[$berikut]--;
                if ($derajat[$berikut] === 0) {
                    $antrean[] = $berikut;
                }
            }
        }

        if (count($urutanTopologi) < count($idTugas)) {
            // Ada siklus: tampilkan semua node di satu kolom agar tetap terbaca.
            $urutanTopologi = $idTugas;
        }

        $level = array_fill_keys($idTugas, 0);

        foreach ($urutanTopologi as $id) {
            foreach ($depKeluar[$id] ?? [] as $berikut) {
                $level[$berikut] = max($level[$berikut], $level[$id] + 1);
            }
        }

        $perLevel = [];

        foreach ($idTugas as $id) {
            $perLevel[$level[$id]][] = $id;
        }

        ksort($perLevel);

        $posisi = [];
        $maxX = 0;
        $maxY = 0;

        foreach ($perLevel as $lv => $daftarId) {
            usort($daftarId, fn (int $a, int $b) => [
                $hasil['tugas'][$a]['mulai_idx'] ?? 0,
                $a,
            ] <=> [
                $hasil['tugas'][$b]['mulai_idx'] ?? 0,
                $b,
            ]);

            foreach ($daftarId as $indeks => $id) {
                $x = self::MARGIN + $lv * self::JARAK_X;
                $y = self::MARGIN + $indeks * self::JARAK_Y;
                $posisi[$id] = ['x' => $x, 'y' => $y];
                $maxX = max($maxX, $x + self::LEBAR_NODE);
                $maxY = max($maxY, $y + self::TINGGI_NODE);
            }
        }

        $node = [];

        foreach ($idTugas as $id) {
            $model = $tugas[$id];
            $jadwal = $hasil['tugas'][$id] ?? null;

            $node[] = [
                'id' => $id,
                'nama' => $model->nama,
                'wbs' => $jadwal['wbs'] ?? '-',
                'mulai' => $jadwal['mulai'] ?? null,
                'selesai' => $jadwal['selesai'] ?? null,
                'durasi' => $jadwal['durasi'] ?? (int) $model->durasi,
                'kritis' => $jadwal['kritis'] ?? false,
                'ringkasan' => $jadwal['ringkasan'] ?? false,
                'progres' => $jadwal['progres'] ?? (int) $model->progres,
                'status' => $jadwal['status'] ?? $model->status,
                'warna' => $model->warna,
                'x' => $posisi[$id]['x'],
                'y' => $posisi[$id]['y'],
                'level' => $level[$id],
            ];
        }

        $tepi = [];

        foreach ($dependensi as $dep) {
            $asalId = (int) $dep->pendahulu_id;
            $tujuanId = (int) $dep->penerus_id;

            if (! isset($posisi[$asalId], $posisi[$tujuanId])) {
                continue;
            }

            $x1 = $posisi[$asalId]['x'] + self::LEBAR_NODE;
            $y1 = $posisi[$asalId]['y'] + intdiv(self::TINGGI_NODE, 2);
            $x2 = $posisi[$tujuanId]['x'];
            $y2 = $posisi[$tujuanId]['y'] + intdiv(self::TINGGI_NODE, 2);

            $pengungkit = max(40, (int) (($x2 - $x1) / 2));

            $tepi[] = [
                'pendahulu_id' => $asalId,
                'penerus_id' => $tujuanId,
                'tipe' => $dep->tipe,
                'jeda' => (int) $dep->jeda,
                'x1' => $x1,
                'y1' => $y1,
                'x2' => $x2,
                'y2' => $y2,
                'path' => sprintf('M %d %d C %d %d, %d %d, %d %d', $x1, $y1, $x1 + $pengungkit, $y1, $x2 - $pengungkit, $y2, $x2, $y2),
            ];
        }

        return [
            'node' => $node,
            'tepi' => $tepi,
            'lebar' => max($maxX + self::MARGIN, 320),
            'tinggi' => max($maxY + self::MARGIN, 180),
        ];
    }
}
