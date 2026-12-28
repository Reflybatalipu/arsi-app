<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use App\Services\PenjadwalProyek;
use Illuminate\View\View;

class GanttController extends Controller
{
    /**
     * Gantt chart proyek: bar tugas di timeline beserta panah ketergantungan.
     */
    public function show(Proyek $proyek, PenjadwalProyek $penjadwal): View
    {
        $this->authorize('view', $proyek);

        $hasil = $penjadwal->hitung($proyek);
        $daftarTugas = $proyek->tugasProyek()->get()->keyBy('id');
        $dependensi = $proyek->ketergantungan()->get();

        return view('proyek.gantt', compact('proyek', 'hasil', 'daftarTugas', 'dependensi'));
    }
}
