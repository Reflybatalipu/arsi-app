<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProyekRequest;
use App\Models\Proyek;
use App\Services\AnalisisSumberDaya;
use App\Services\PenjadwalProyek;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProyekController extends Controller
{
    /**
     * Daftar proyek sesuai lingkup kelas & kolaborasi pengguna.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Proyek::class);

        $user = $request->user();
        $lingkup = $request->query('lingkup');

        $proyek = Proyek::query()
            ->untukPengguna($user)
            ->when($lingkup === 'saya', fn ($query) => $query->dikelolaAtauDiikuti($user))
            ->when($lingkup === 'kelas' && $user->kelas !== null, fn ($query) => $query->whereRaw('LOWER(kelas) = ?', [mb_strtolower($user->kelas)]))
            ->with('user:id,name')
            ->withCount(['tugasProyek', 'anggota'])
            ->withExists(['anggota as sebagai_kolaborator' => fn ($query) => $query->where('user_id', $user->id)])
            ->orderByDesc('created_at')
            ->paginate(9)
            ->withQueryString();

        return view('proyek.index', compact('proyek'));
    }

    /**
     * Formulir proyek baru.
     */
    public function create(): View
    {
        $this->authorize('create', Proyek::class);

        return view('proyek.create');
    }

    /**
     * Simpan proyek baru.
     */
    public function store(StoreProyekRequest $request): RedirectResponse
    {
        $proyek = $request->user()->proyek()->create([
            ...$request->validated(),
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);

        return redirect()->route('proyek.show', $proyek)->with('success', 'Proyek berhasil dibuat.');
    }

    /**
     * Ringkasan proyek: jadwal, jalur kritis, ketergantungan, bentrok tim.
     */
    public function show(Proyek $proyek, PenjadwalProyek $penjadwal, AnalisisSumberDaya $analisisSumberDaya): View
    {
        $this->authorize('view', $proyek);

        $hasil = $penjadwal->hitung($proyek);
        $analisis = $analisisSumberDaya->analisis($proyek, $hasil);
        $daftarTugas = $proyek->tugasProyek()->get()->keyBy('id');
        $ketergantungan = $proyek->ketergantungan()
            ->with(['pendahulu:id,nama', 'penerus:id,nama'])
            ->get();
        $daftarAnggota = $proyek->anggota()->orderBy('nama')->get();

        return view('proyek.show', compact(
            'proyek',
            'hasil',
            'analisis',
            'daftarTugas',
            'ketergantungan',
            'daftarAnggota',
        ));
    }

    /**
     * Formulir ubah proyek.
     */
    public function edit(Proyek $proyek): View
    {
        $this->authorize('kelolaProyek', $proyek);

        return view('proyek.edit', compact('proyek'));
    }

    /**
     * Perbarui proyek.
     */
    public function update(StoreProyekRequest $request, Proyek $proyek, PenjadwalProyek $penjadwal): RedirectResponse
    {
        $this->authorize('kelolaProyek', $proyek);

        $proyek->update($request->validated());
        $penjadwal->sinkronkan($proyek);

        return redirect()->route('proyek.show', $proyek)->with('success', 'Proyek berhasil diperbarui.');
    }

    /**
     * Hapus proyek beserta seluruh isinya (cascade).
     */
    public function destroy(Proyek $proyek): RedirectResponse
    {
        $this->authorize('delete', $proyek);

        $proyek->delete();

        return redirect()->route('proyek.index')->with('success', 'Proyek berhasil dihapus.');
    }
}
