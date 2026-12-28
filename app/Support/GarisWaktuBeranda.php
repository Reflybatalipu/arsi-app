<?php

namespace App\Support;

use App\Enums\StatusTugasProyek;
use App\Models\Proyek;
use App\Models\Tugas;
use App\Models\TugasProyek;
use App\Models\User;
use App\Services\PenjadwalProyek;
use Carbon\Carbon;

/**
 * Data garis waktu (diagram batang ala Gantt) untuk beranda.
 *
 * Menggabungkan tiga sumber yang selalu dibaca langsung dari database
 * (tidak ada salinan data), sehingga perubahan tugas proyek, tugas kuliah,
 * maupun agenda langsung tercermin di diagram:
 * - tugas proyek milik pengguna (dihitung oleh PenjadwalProyek yang sama
 *   dengan halaman Gantt proyek) → tampil sebagai batang;
 * - tugas kuliah berdasarkan tenggat → tampil sebagai penanda ◆;
 * - agenda pribadi berdasarkan tanggal → tampil sebagai penanda ◆.
 */
final class GarisWaktuBeranda
{
    public const JENIS_PROYEK = 'proyek';

    public const JENIS_TUGAS = 'tugas';

    public const JENIS_AGENDA = 'agenda';

    public const WARNA_TUGAS = '#0067c0';

    public const WARNA_AGENDA = '#7c3aed';

    public const WARNA_SELESAI = '#107c41';

    public const WARNA_LEWAT = '#c42b1c';

    /**
     * Batas rentang garis waktu: 30 hari ke belakang sampai 6 bulan ke depan.
     */
    public const JENDELA_LAMPAU_HARI = 30;

    public const JENDELA_MAJU_BULAN = 6;

    public function __construct(private readonly PenjadwalProyek $penjadwal) {}

    /**
     * @return array{
     *     baris: array<int, array<string, mixed>>,
     *     hari: array<int, array{tanggal: Carbon, kerja: bool}>,
     *     mulai: ?Carbon,
     *     selesai: ?Carbon,
     *     proyek: array<int, array<string, mixed>>,
     *     jumlah: array{proyek: int, tugas: int, agenda: int, total: int}
     * }
     */
    public function susun(User $user): array
    {
        $batasLampau = Carbon::today()->subDays(self::JENDELA_LAMPAU_HARI);
        $batasMaju = Carbon::today()->addMonths(self::JENDELA_MAJU_BULAN);

        $baris = [];
        $ringkasanProyek = [];
        $jumlahTugasProyek = 0;

        // 1. Tugas proyek milik pengguna atau tempat pengguna menjadi kolaborator.
        $daftarProyek = Proyek::query()
            ->dikelolaAtauDiikuti($user)
            ->withCount(['tugasProyek', 'anggota'])
            ->orderBy('tanggal_mulai')
            ->get();

        foreach ($daftarProyek as $proyek) {
            $hasil = $this->penjadwal->hitung($proyek);

            $ringkasanProyek[] = [
                'proyek' => $proyek,
                'selesai' => $hasil['siklik'] ? $proyek->tanggal_selesai : $hasil['selesai'],
                'durasi' => $hasil['durasi_hari_kerja'],
                'progres' => $hasil['progres'] ?? 0,
                'kolaborator' => (int) $proyek->user_id !== $user->id,
                'jumlah_tugas' => (int) $proyek->tugas_proyek_count,
                'jumlah_anggota' => (int) $proyek->anggota_count,
                'jumlah_kritis' => $hasil['siklik']
                    ? 0
                    : count(array_filter($hasil['tugas'], fn (array $jadwal) => $jadwal['kritis'])),
                'siklik' => $hasil['siklik'],
            ];

            if ($hasil['siklik']) {
                continue;
            }

            $daftarTugas = $proyek->tugasProyek()->get()->keyBy('id');

            foreach ($hasil['urutan'] as $urutan) {
                $tugas = $daftarTugas[$urutan['id']] ?? null;
                $jadwal = $hasil['tugas'][$urutan['id']] ?? null;

                if (! $tugas || ! $jadwal) {
                    continue;
                }

                $mulai = $jadwal['mulai']->copy()->startOfDay();
                $selesai = $jadwal['selesai']->copy()->startOfDay();

                if ($selesai->lt($batasLampau) || $mulai->gt($batasMaju)) {
                    continue;
                }

                $statusTp = $jadwal['status'] ?? $tugas->status;
                $progresTp = (int) ($jadwal['progres'] ?? $tugas->progres ?? 0);
                $selesaiTp = $statusTp === StatusTugasProyek::Selesai;
                $lewatTp = ! $selesaiTp && $jadwal['selesai']->copy()->endOfDay()->isPast();

                $baris[] = [
                    'kunci' => 'proyek-'.$tugas->id,
                    'jenis' => self::JENIS_PROYEK,
                    'judul' => $tugas->nama,
                    'konteks' => $proyek->nama,
                    'mulai' => $mulai->lt($batasLampau) ? $batasLampau->copy() : $mulai,
                    'selesai' => $selesai->gt($batasMaju) ? $batasMaju->copy() : $selesai,
                    'warna' => $selesaiTp ? self::WARNA_SELESAI : ($tugas->warna ?: TugasProyek::WARNA_BAWAAN),
                    'status' => $selesaiTp ? 'selesai' : ($lewatTp ? 'lewat' : 'aktif'),
                    'status_label' => ($statusTp instanceof StatusTugasProyek ? $statusTp->label() : 'Terjadwal').' ('.$progresTp.'%)',
                    'progres' => $progresTp,
                    'url' => route('proyek.tugas.show', [$proyek, $tugas]),
                    'ikon' => 'diagram-project',
                    'milestone' => false,
                    'kritis' => (bool) ($jadwal['kritis'] ?? false),
                ];
                $jumlahTugasProyek++;
            }
        }

        // 2. Tugas kuliah (umum atau sesuai kelas pengguna).
        $tugasSelesaiIds = $user->tugasSelesai()->pluck('tugas_id');

        $daftarTugasKuliah = Tugas::query()
            ->untukPengguna($user)
            ->whereNotNull('tenggat')
            ->whereDate('tenggat', '>=', $batasLampau->toDateString())
            ->whereDate('tenggat', '<=', $batasMaju->toDateString())
            ->orderBy('tenggat')
            ->get();

        foreach ($daftarTugasKuliah as $tugas) {
            $tanggal = $tugas->tenggat->copy()->startOfDay();
            $selesai = $tugasSelesaiIds->contains($tugas->id);
            $lewat = ! $selesai && $tugas->tenggat->copy()->endOfDay()->isPast();

            $baris[] = [
                'kunci' => 'tugas-'.$tugas->id,
                'jenis' => self::JENIS_TUGAS,
                'judul' => $tugas->judul,
                'konteks' => trim(($tugas->mata_kuliah ?: 'Tugas kuliah')
                    .($tugas->dosen ? ' · '.$tugas->dosen : '')),
                'mulai' => $tanggal,
                'selesai' => $tanggal->copy(),
                'warna' => $selesai ? self::WARNA_SELESAI : ($lewat ? self::WARNA_LEWAT : self::WARNA_TUGAS),
                'status' => $selesai ? 'selesai' : ($lewat ? 'lewat' : 'aktif'),
                'status_label' => $selesai ? 'Selesai' : ($lewat ? 'Lewat waktu' : 'Akan datang'),
                'url' => route('tugas.show', $tugas),
                'ikon' => 'list-check',
                'milestone' => true,
                'kritis' => false,
            ];
        }

        // 3. Agenda pribadi pengguna.
        $daftarAgenda = $user->agendas()
            ->whereDate('tanggal', '>=', $batasLampau->toDateString())
            ->whereDate('tanggal', '<=', $batasMaju->toDateString())
            ->orderBy('tanggal')
            ->get();

        foreach ($daftarAgenda as $agenda) {
            $tanggal = $agenda->tanggal->copy()->startOfDay();
            $sudahLewat = $agenda->waktuMulai()->isPast();
            $jam = $agenda->waktu ? substr((string) $agenda->waktu, 0, 5) : null;

            $baris[] = [
                'kunci' => 'agenda-'.$agenda->id,
                'jenis' => self::JENIS_AGENDA,
                'judul' => $agenda->judul,
                'konteks' => trim(ucfirst($agenda->jenis ?: 'agenda').($jam ? ' · '.$jam : '')),
                'mulai' => $tanggal,
                'selesai' => $tanggal->copy(),
                'warna' => self::WARNA_AGENDA,
                'status' => $sudahLewat ? 'selesai' : 'aktif',
                'status_label' => $sudahLewat ? 'Sudah selesai' : 'Akan datang',
                'url' => route('agenda.show', $agenda),
                'ikon' => 'calendar-days',
                'milestone' => true,
                'kritis' => false,
            ];
        }

        $jumlah = [
            'proyek' => $jumlahTugasProyek,
            'tugas' => $daftarTugasKuliah->count(),
            'agenda' => $daftarAgenda->count(),
            'total' => count($baris),
        ];

        $urutanJenis = [self::JENIS_PROYEK => 0, self::JENIS_TUGAS => 1, self::JENIS_AGENDA => 2];

        usort($baris, fn (array $a, array $b) => [
            $a['mulai']->timestamp,
            $urutanJenis[$a['jenis']],
            mb_strtolower($a['judul']),
        ] <=> [
            $b['mulai']->timestamp,
            $urutanJenis[$b['jenis']],
            mb_strtolower($b['judul']),
        ]);

        if ($baris === []) {
            return [
                'baris' => [],
                'hari' => [],
                'mulai' => null,
                'selesai' => null,
                'proyek' => $ringkasanProyek,
                'jumlah' => $jumlah,
            ];
        }

        $mulai = $baris[0]['mulai']->copy();
        $selesai = $baris[0]['selesai']->copy();

        foreach ($baris as $item) {
            if ($item['mulai']->lt($mulai)) {
                $mulai = $item['mulai']->copy();
            }

            if ($item['selesai']->gt($selesai)) {
                $selesai = $item['selesai']->copy();
            }
        }

        // Ruang kosong di kiri-kanan agar bar tidak menempel tepi timeline.
        $mulai->subDays(2);
        $selesai->addDays(2);

        foreach ($baris as $i => $item) {
            $offset = (int) round(($item['mulai']->timestamp - $mulai->timestamp) / 86400);
            $span = (int) round(($item['selesai']->timestamp - $item['mulai']->timestamp) / 86400) + 1;

            $baris[$i]['offset'] = max(0, $offset);
            $baris[$i]['span'] = max(1, $span);
        }

        $hari = [];
        $kursor = $mulai->copy();

        while ($kursor->lte($selesai)) {
            $hari[] = [
                'tanggal' => $kursor->copy(),
                'kerja' => $kursor->dayOfWeekIso <= 5,
            ];

            $kursor->addDay();
        }

        return [
            'baris' => $baris,
            'hari' => $hari,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'proyek' => $ringkasanProyek,
            'jumlah' => $jumlah,
        ];
    }
}
