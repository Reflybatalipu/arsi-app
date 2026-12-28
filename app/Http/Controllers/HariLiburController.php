<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHariLiburRequest;
use App\Models\HariLibur;
use App\Models\Proyek;
use App\Services\PenjadwalProyek;
use Illuminate\Http\RedirectResponse;

class HariLiburController extends Controller
{
    /**
     * Tambah hari libur khusus/nasional (sekali atau berulang tiap tahun).
     */
    public function store(StoreHariLiburRequest $request, Proyek $proyek, PenjadwalProyek $penjadwal): RedirectResponse
    {
        $data = $request->validated();
        $data['berulang'] = (bool) ($data['berulang'] ?? false);

        $proyek->hariLibur()->create($data);
        $penjadwal->sinkronkan($proyek);

        return back()->with('success', 'Hari libur berhasil ditambahkan.');
    }

    /**
     * Hapus hari libur.
     */
    public function destroy(Proyek $proyek, HariLibur $hariLibur, PenjadwalProyek $penjadwal): RedirectResponse
    {
        $this->authorize('update', $proyek);
        abort_unless((int) $hariLibur->proyek_id === $proyek->id, 404);

        $hariLibur->delete();
        $penjadwal->sinkronkan($proyek);

        return back()->with('success', 'Hari libur berhasil dihapus.');
    }
}
