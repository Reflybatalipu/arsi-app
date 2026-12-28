<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use App\Services\AnalisisSumberDaya;
use App\Services\PenjadwalProyek;
use Illuminate\View\View;

class SumberDayaController extends Controller
{
    /**
     * Resource chart: beban kerja tiap anggota + peringatan bentrok.
     */
    public function show(Proyek $proyek, PenjadwalProyek $penjadwal, AnalisisSumberDaya $analisisSumberDaya): View
    {
        $this->authorize('view', $proyek);

        $hasil = $penjadwal->hitung($proyek);
        $analisis = $analisisSumberDaya->analisis($proyek, $hasil);

        return view('proyek.sumber-daya', compact('proyek', 'hasil', 'analisis'));
    }
}
