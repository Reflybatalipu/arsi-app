<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTugasProyekRequest;
use App\Models\Proyek;
use App\Models\TugasProyek;
use App\Services\PenjadwalProyek;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TugasProyekController extends Controller
{
    /**
     * Daftar tugas proyek berurutan sesuai WBS.
     */
    public function index(Proyek $proyek, PenjadwalProyek $penjadwal): View
    {
        $this->authorize('view', $proyek);

        $hasil = $penjadwal->hitung($proyek);
        $daftarTugas = $proyek->tugasProyek()
            ->with(['anggota:id,nama', 'induk:id,nama'])
            ->get()
            ->keyBy('id');
        $ketergantunganMasuk = $proyek->ketergantungan()
            ->with('pendahulu:id,nama')
            ->get()
            ->groupBy('penerus_id');

        return view('proyek.tugas.index', compact(
            'proyek',
            'hasil',
            'daftarTugas',
            'ketergantunganMasuk',
        ));
    }

    /**
     * Formulir tugas proyek baru.
     */
    public function create(Proyek $proyek, PenjadwalProyek $penjadwal): View
    {
        $this->authorize('update', $proyek);

        $hasil = $penjadwal->hitung($proyek);

        return view('proyek.tugas.create', $this->dataForm($proyek, null, $hasil));
    }

    /**
     * Simpan tugas proyek baru beserta penugasan anggotanya.
     */
    public function store(StoreTugasProyekRequest $request, Proyek $proyek, PenjadwalProyek $penjadwal): RedirectResponse
    {
        $data = $this->pecahData($request->validated());

        $tugas = $proyek->tugasProyek()->create($data['tugas']);
        $this->simpanPenugasan($tugas, $data['anggota'], $data['peran']);

        $penjadwal->sinkronkan($proyek);

        return redirect()
            ->route('proyek.tugas.index', $proyek)
            ->with('success', 'Tugas proyek berhasil ditambahkan.');
    }

    /**
     * Detail satu tugas proyek.
     */
    public function show(Proyek $proyek, TugasProyek $tugas, PenjadwalProyek $penjadwal): View
    {
        $this->authorize('view', $proyek);
        $this->pastikanMilik($proyek, $tugas);

        $hasil = $penjadwal->hitung($proyek);

        $tugas->load([
            'induk:id,nama',
            'anakan:id,nama',
            'anggota',
            'ketergantunganMasuk.pendahulu:id,nama',
            'ketergantunganKeluar.penerus:id,nama',
        ]);

        $jadwal = $hasil['tugas'][$tugas->id] ?? null;

        return view('proyek.tugas.show', compact('proyek', 'tugas', 'hasil', 'jadwal'));
    }

    /**
     * Formulir ubah tugas proyek.
     */
    public function edit(Proyek $proyek, TugasProyek $tugas, PenjadwalProyek $penjadwal): View
    {
        $this->authorize('update', $proyek);
        $this->pastikanMilik($proyek, $tugas);

        $hasil = $penjadwal->hitung($proyek);

        return view('proyek.tugas.edit', [
            ...$this->dataForm($proyek, $tugas, $hasil),
            'tugas' => $tugas,
        ]);
    }

    /**
     * Perbarui tugas proyek dan penugasan anggotanya.
     */
    public function update(StoreTugasProyekRequest $request, Proyek $proyek, TugasProyek $tugas, PenjadwalProyek $penjadwal): RedirectResponse
    {
        $this->authorize('update', $proyek);
        $this->pastikanMilik($proyek, $tugas);

        $data = $this->pecahData($request->validated());

        $tugas->update($data['tugas']);
        $this->simpanPenugasan($tugas, $data['anggota'], $data['peran']);

        $penjadwal->sinkronkan($proyek);

        return redirect()
            ->route('proyek.tugas.index', $proyek)
            ->with('success', 'Tugas proyek berhasil diperbarui.');
    }

    /**
     * Hapus tugas proyek (sub-tugas & ketergantungan ikut terhapus).
     */
    public function destroy(Proyek $proyek, TugasProyek $tugas, PenjadwalProyek $penjadwal): RedirectResponse
    {
        $this->authorize('update', $proyek);
        $this->pastikanMilik($proyek, $tugas);

        $tugas->delete();
        $penjadwal->sinkronkan($proyek);

        return redirect()
            ->route('proyek.tugas.index', $proyek)
            ->with('success', 'Tugas proyek berhasil dihapus.');
    }

    /**
     * Data bersama untuk form tambah/ubah tugas.
     *
     * @param  array<string, mixed>  $hasil
     * @return array<string, mixed>
     */
    private function dataForm(Proyek $proyek, ?TugasProyek $tugas, array $hasil): array
    {
        $semuaTugas = $proyek->tugasProyek()->get()->keyBy('id');
        $daftarAnggota = $proyek->anggota()->orderBy('nama')->get();

        $terlarang = [];

        if ($tugas !== null) {
            $terlarang = $this->kumpulkanTurunan($proyek, $tugas);
            $terlarang[] = $tugas->id;
        }

        $opsiInduk = collect($hasil['urutan'])
            ->reject(fn (array $item) => in_array($item['id'], $terlarang, true))
            ->map(fn (array $item) => [
                'id' => $item['id'],
                'label' => str_repeat('— ', $item['level']).$item['wbs'].' '.($semuaTugas[$item['id']]->nama ?? ''),
            ])
            ->values();

        $anggotaTerpilih = [];
        $peranTerpilih = [];

        if ($tugas !== null) {
            foreach ($tugas->anggota()->get() as $anggota) {
                $anggotaTerpilih[] = $anggota->id;
                $peranTerpilih[$anggota->id] = $anggota->pivot->peran;
            }
        }

        return [
            'proyek' => $proyek,
            'hasil' => $hasil,
            'daftarAnggota' => $daftarAnggota,
            'opsiInduk' => $opsiInduk,
            'anggotaTerpilih' => $anggotaTerpilih,
            'peranTerpilih' => $peranTerpilih,
        ];
    }

    /**
     * Pisahkan data tugas dari data penugasan anggota.
     *
     * @param  array<string, mixed>  $validated
     * @return array{tugas: array<string, mixed>, anggota: array<int, int|string>, peran: array<int|string, ?string>}
     */
    private function pecahData(array $validated): array
    {
        $anggota = $validated['anggota'] ?? [];
        $peran = $validated['peran'] ?? [];

        unset($validated['anggota'], $validated['peran']);

        return [
            'tugas' => $validated,
            'anggota' => $anggota,
            'peran' => $peran,
        ];
    }

    /**
     * @param  array<int, int|string>  $anggota
     * @param  array<int|string, ?string>  $peran
     */
    private function simpanPenugasan(TugasProyek $tugas, array $anggota, array $peran): void
    {
        $payload = [];

        foreach ($anggota as $id) {
            $payload[(int) $id] = ['peran' => $peran[$id] ?? null];
        }

        $tugas->anggota()->sync($payload);
    }

    /**
     * Daftar id turunan (anak, cucu, dst.) dari sebuah tugas.
     *
     * @return array<int, int>
     */
    private function kumpulkanTurunan(Proyek $proyek, TugasProyek $akar): array
    {
        $semua = $proyek->tugasProyek()->get(['id', 'induk_id']);
        $anakMap = [];

        foreach ($semua as $tugas) {
            if ($tugas->induk_id !== null) {
                $anakMap[(int) $tugas->induk_id][] = (int) $tugas->id;
            }
        }

        $hasil = [];
        $antrean = $anakMap[$akar->id] ?? [];

        while ($antrean !== []) {
            $kini = array_shift($antrean);

            if (in_array($kini, $hasil, true)) {
                continue;
            }

            $hasil[] = $kini;

            foreach ($anakMap[$kini] ?? [] as $anakId) {
                $antrean[] = $anakId;
            }
        }

        return $hasil;
    }

    private function pastikanMilik(Proyek $proyek, TugasProyek $tugas): void
    {
        abort_unless((int) $tugas->proyek_id === $proyek->id, 404);
    }
}
