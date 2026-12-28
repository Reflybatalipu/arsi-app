<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCutiAnggotaRequest;
use App\Models\AnggotaProyek;
use App\Models\CutiAnggota;
use App\Models\Proyek;
use Illuminate\Http\RedirectResponse;

class CutiAnggotaController extends Controller
{
    /**
     * Tambah cuti/hari libur pribadi anggota.
     */
    public function store(StoreCutiAnggotaRequest $request, Proyek $proyek, AnggotaProyek $anggota): RedirectResponse
    {
        abort_unless((int) $anggota->proyek_id === $proyek->id, 404);

        $anggota->cuti()->create($request->validated());

        return back()->with('success', 'Cuti anggota berhasil ditambahkan.');
    }

    /**
     * Hapus cuti anggota.
     */
    public function destroy(Proyek $proyek, AnggotaProyek $anggota, CutiAnggota $cuti): RedirectResponse
    {
        $this->authorize('update', $proyek);
        abort_unless((int) $anggota->proyek_id === $proyek->id, 404);
        abort_unless((int) $cuti->anggota_proyek_id === $anggota->id, 404);

        $cuti->delete();

        return back()->with('success', 'Cuti anggota berhasil dihapus.');
    }
}
