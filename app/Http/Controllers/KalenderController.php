<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateKalenderRequest;
use App\Models\Proyek;
use App\Services\PenjadwalProyek;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KalenderController extends Controller
{
    /**
     * Halaman kalender kerja: hari kerja mingguan & hari libur.
     */
    public function edit(Proyek $proyek): View
    {
        $this->authorize('view', $proyek);

        $hariLibur = $proyek->hariLibur()
            ->orderBy('tanggal')
            ->get();

        return view('proyek.kalender', compact('proyek', 'hariLibur'));
    }

    /**
     * Simpan pengaturan hari kerja mingguan dan hitung ulang jadwal.
     */
    public function update(UpdateKalenderRequest $request, Proyek $proyek, PenjadwalProyek $penjadwal): RedirectResponse
    {
        $hariKerja = collect($request->validated('hari_kerja'))
            ->map(fn ($hari) => (int) $hari)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $proyek->update(['hari_kerja' => $hariKerja]);
        $penjadwal->sinkronkan($proyek);

        return redirect()
            ->route('proyek.kalender.edit', $proyek)
            ->with('success', 'Kalender kerja diperbarui dan jadwal proyek dihitung ulang.');
    }
}
