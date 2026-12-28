<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use App\Services\PenjadwalProyek;
use App\Services\PenyusunPert;
use Illuminate\View\View;

class PertController extends Controller
{
    /**
     * PERT chart: node tugas & panah ketergantungan.
     */
    public function show(Proyek $proyek, PenjadwalProyek $penjadwal, PenyusunPert $penyusunPert): View
    {
        $this->authorize('view', $proyek);

        $hasil = $penjadwal->hitung($proyek);
        $diagram = $penyusunPert->susun($proyek, $hasil);

        return view('proyek.pert', compact('proyek', 'hasil', 'diagram'));
    }
}
