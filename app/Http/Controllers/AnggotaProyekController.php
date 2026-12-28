<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnggotaProyekRequest;
use App\Models\AnggotaProyek;
use App\Models\Proyek;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AnggotaProyekController extends Controller
{
    /**
     * Daftar anggota tim proyek.
     */
    public function index(Proyek $proyek): View
    {
        $this->authorize('view', $proyek);

        $anggota = $proyek->anggota()
            ->withCount(['tugas', 'cuti'])
            ->orderBy('nama')
            ->get();

        return view('proyek.anggota.index', compact('proyek', 'anggota'));
    }

    /**
     * Formulir anggota baru.
     */
    public function create(Proyek $proyek): View
    {
        $this->authorize('update', $proyek);

        return view('proyek.anggota.create', compact('proyek'));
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
    public function show(Proyek $proyek, AnggotaProyek $anggota): View
    {
        $this->authorize('view', $proyek);
        $this->pastikanMilik($proyek, $anggota);

        $anggota->load([
            'cuti' => fn ($query) => $query->orderBy('tanggal_mulai'),
            'tugas',
        ]);

        return view('proyek.anggota.show', compact('proyek', 'anggota'));
    }

    /**
     * Formulir ubah anggota.
     */
    public function edit(Proyek $proyek, AnggotaProyek $anggota): View
    {
        $this->authorize('update', $proyek);
        $this->pastikanMilik($proyek, $anggota);

        return view('proyek.anggota.edit', compact('proyek', 'anggota'));
    }

    /**
     * Perbarui anggota.
     */
    public function update(StoreAnggotaProyekRequest $request, Proyek $proyek, AnggotaProyek $anggota): RedirectResponse
    {
        $this->authorize('update', $proyek);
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
        $this->authorize('update', $proyek);
        $this->pastikanMilik($proyek, $anggota);

        $anggota->delete();

        return redirect()
            ->route('proyek.anggota.index', $proyek)
            ->with('success', 'Anggota tim berhasil dihapus.');
    }

    private function pastikanMilik(Proyek $proyek, AnggotaProyek $anggota): void
    {
        abort_unless((int) $anggota->proyek_id === $proyek->id, 404);
    }
}
