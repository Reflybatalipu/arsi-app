<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKetergantunganRequest;
use App\Models\Ketergantungan;
use App\Models\Proyek;
use App\Services\PenjadwalProyek;
use Illuminate\Http\RedirectResponse;

class KetergantunganController extends Controller
{
    /**
     * Tambah ketergantungan antar tugas.
     */
    public function store(StoreKetergantunganRequest $request, Proyek $proyek, PenjadwalProyek $penjadwal): RedirectResponse
    {
        $data = $request->validated();
        $data['jeda'] = (int) ($data['jeda'] ?? 0);

        $proyek->ketergantungan()->create($data);
        $penjadwal->sinkronkan($proyek);

        return back()->with('success', 'Ketergantungan berhasil ditambahkan.');
    }

    /**
     * Ubah tipe/jeda ketergantungan.
     */
    public function update(
        StoreKetergantunganRequest $request,
        Proyek $proyek,
        Ketergantungan $ketergantungan,
        PenjadwalProyek $penjadwal,
    ): RedirectResponse {
        abort_unless((int) $ketergantungan->proyek_id === $proyek->id, 404);

        $data = $request->validated();
        $data['jeda'] = (int) ($data['jeda'] ?? 0);

        $ketergantungan->update($data);
        $penjadwal->sinkronkan($proyek);

        return back()->with('success', 'Ketergantungan berhasil diperbarui.');
    }

    /**
     * Hapus ketergantungan.
     */
    public function destroy(Proyek $proyek, Ketergantungan $ketergantungan, PenjadwalProyek $penjadwal): RedirectResponse
    {
        $this->authorize('update', $proyek);
        abort_unless((int) $ketergantungan->proyek_id === $proyek->id, 404);

        $ketergantungan->delete();
        $penjadwal->sinkronkan($proyek);

        return back()->with('success', 'Ketergantungan berhasil dihapus.');
    }
}
