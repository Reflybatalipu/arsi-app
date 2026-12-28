<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnggotaProyekRequest;
use App\Models\AnggotaProyek;
use App\Models\Proyek;
use App\Models\User;
use App\Services\AnalisisSumberDaya;
use App\Services\PenjadwalProyek;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AnggotaProyekController extends Controller
{
    /**
     * Daftar anggota tim proyek.
     */
    public function index(Proyek $proyek, PenjadwalProyek $penjadwal, AnalisisSumberDaya $analisisSumberDaya): View
    {
        $this->authorize('view', $proyek);

        $hasil = $penjadwal->hitung($proyek);
        $analisis = $analisisSumberDaya->analisis($proyek, $hasil);

        $anggota = $proyek->anggota()
            ->with('user:id,name,email,kelas')
            ->withCount(['tugas', 'cuti'])
            ->orderBy('nama')
            ->get();

        $rekapAnggota = collect($analisis['anggota'])->keyBy(fn (array $baris) => $baris['anggota']->id);

        return view('proyek.anggota.index', compact('proyek', 'anggota', 'analisis', 'rekapAnggota'));
    }

    /**
     * Formulir anggota baru.
     */
    public function create(Proyek $proyek): View
    {
        $this->authorize('kelolaProyek', $proyek);

        $daftarPengguna = $this->opsiPengguna($proyek);

        return view('proyek.anggota.create', compact('proyek', 'daftarPengguna'));
    }

    /**
     * Simpan anggota baru.
     */
    public function store(StoreAnggotaProyekRequest $request, Proyek $proyek): RedirectResponse
    {
        $anggota = $proyek->anggota()->create($request->validated());

        return redirect()
            ->route('proyek.anggota.show', [$proyek, $anggota])
            ->with('success', 'Anggota tim berhasil ditambahkan.');
    }

    /**
     * Detail anggota: data diri, cuti pribadi, dan tugas yang ditugaskan.
     */
    public function show(Proyek $proyek, AnggotaProyek $anggota, PenjadwalProyek $penjadwal): View
    {
        $this->authorize('view', $proyek);
        $this->pastikanMilik($proyek, $anggota);

        $hasil = $penjadwal->hitung($proyek);

        $anggota->load([
            'user:id,name,email,kelas',
            'cuti' => fn ($query) => $query->orderBy('tanggal_mulai'),
            'tugas',
        ]);

        return view('proyek.anggota.show', compact('proyek', 'anggota', 'hasil'));
    }

    /**
     * Formulir ubah anggota.
     */
    public function edit(Proyek $proyek, AnggotaProyek $anggota): View
    {
        $this->authorize('kelolaProyek', $proyek);
        $this->pastikanMilik($proyek, $anggota);

        $daftarPengguna = $this->opsiPengguna($proyek, $anggota->user_id);

        return view('proyek.anggota.edit', compact('proyek', 'anggota', 'daftarPengguna'));
    }

    /**
     * Perbarui anggota.
     */
    public function update(StoreAnggotaProyekRequest $request, Proyek $proyek, AnggotaProyek $anggota): RedirectResponse
    {
        $this->authorize('kelolaProyek', $proyek);
        $this->pastikanMilik($proyek, $anggota);

        $anggota->update($request->validated());

        return redirect()
            ->route('proyek.anggota.show', [$proyek, $anggota])
            ->with('success', 'Anggota tim berhasil diperbarui.');
    }

    /**
     * Hapus anggota.
     */
    public function destroy(Proyek $proyek, AnggotaProyek $anggota): RedirectResponse
    {
        $this->authorize('kelolaProyek', $proyek);
        $this->pastikanMilik($proyek, $anggota);

        $anggota->delete();

        return redirect()
            ->route('proyek.anggota.index', $proyek)
            ->with('success', 'Anggota tim berhasil dihapus.');
    }

    private function opsiPengguna(Proyek $proyek, ?int $kecualiUserId = null)
    {
        $terpakai = $proyek->anggota()
            ->whereNotNull('user_id')
            ->when($kecualiUserId, fn ($query) => $query->where('user_id', '!=', $kecualiUserId))
            ->pluck('user_id');

        return User::query()
            ->whereNotIn('id', $terpakai)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'kelas']);
    }

    private function pastikanMilik(Proyek $proyek, AnggotaProyek $anggota): void
    {
        abort_unless((int) $anggota->proyek_id === $proyek->id, 404);
    }
}
