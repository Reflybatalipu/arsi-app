<?php

use App\Enums\TipeKetergantungan;
use App\Models\HariLibur;
use App\Models\Ketergantungan;
use App\Models\Proyek;
use App\Models\TugasProyek;
use App\Services\PenjadwalProyek;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Buat proyek dengan tanggal mulai Senin 5 Januari 2026 dan hari kerja Senin–Jumat.
 */
function proyekJadwal(array $atribut = []): Proyek
{
    return Proyek::factory()->create([
        'tanggal_mulai' => '2026-01-05',
        'hari_kerja' => [1, 2, 3, 4, 5],
        ...$atribut,
    ]);
}

function tugasJadwal(Proyek $proyek, string $nama, int $durasi, array $atribut = []): TugasProyek
{
    return TugasProyek::factory()->create([
        'proyek_id' => $proyek->id,
        'nama' => $nama,
        'durasi' => $durasi,
        ...$atribut,
    ]);
}

function jadwal(Proyek $proyek): array
{
    return app(PenjadwalProyek::class)->hitung($proyek->fresh());
}

test('finish-start menjadwalkan penerus setelah pendahulu selesai dan melewati akhir pekan', function () {
    $proyek = proyekJadwal();
    $a = tugasJadwal($proyek, 'A', 3);
    $b = tugasJadwal($proyek, 'B', 2);

    Ketergantungan::factory()->create([
        'proyek_id' => $proyek->id,
        'pendahulu_id' => $a->id,
        'penerus_id' => $b->id,
        'tipe' => TipeKetergantungan::FinishStart,
        'jeda' => 0,
    ]);

    $hasil = jadwal($proyek);

    // A: Senin 5 Jan – Rabu 7 Jan. B: Kamis 8 Jan – Jumat 9 Jan.
    expect($hasil['tugas'][$a->id]['mulai']->toDateString())->toBe('2026-01-05')
        ->and($hasil['tugas'][$a->id]['selesai']->toDateString())->toBe('2026-01-07')
        ->and($hasil['tugas'][$b->id]['mulai']->toDateString())->toBe('2026-01-08')
        ->and($hasil['tugas'][$b->id]['selesai']->toDateString())->toBe('2026-01-09')
        ->and($hasil['durasi_hari_kerja'])->toBe(5)
        ->and($hasil['selesai']->toDateString())->toBe('2026-01-09');
});

test('start-start dengan jeda 3 hari kerja memulai penerus 3 hari kerja setelah pendahulu mulai', function () {
    $proyek = proyekJadwal();
    $a = tugasJadwal($proyek, 'A', 5);
    $b = tugasJadwal($proyek, 'B', 2);

    Ketergantungan::factory()->create([
        'proyek_id' => $proyek->id,
        'pendahulu_id' => $a->id,
        'penerus_id' => $b->id,
        'tipe' => TipeKetergantungan::StartStart,
        'jeda' => 3,
    ]);

    $hasil = jadwal($proyek);

    // A mulai Senin 5 Jan (indeks 0). B mulai indeks 3 = Kamis 8 Jan.
    expect($hasil['tugas'][$b->id]['mulai']->toDateString())->toBe('2026-01-08')
        ->and($hasil['tugas'][$b->id]['selesai']->toDateString())->toBe('2026-01-09');
});

test('finish-finish dengan jeda menyamakan akhir penerus dengan akhir pendahulu plus jeda', function () {
    $proyek = proyekJadwal();
    $a = tugasJadwal($proyek, 'A', 5); // 5–9 Jan
    $b = tugasJadwal($proyek, 'B', 2);

    Ketergantungan::factory()->create([
        'proyek_id' => $proyek->id,
        'pendahulu_id' => $a->id,
        'penerus_id' => $b->id,
        'tipe' => TipeKetergantungan::FinishFinish,
        'jeda' => 1,
    ]);

    $hasil = jadwal($proyek);

    // A selesai Jumat 9 Jan; jeda 1 hari kerja → B harus selesai Senin 12 Jan.
    expect($hasil['tugas'][$b->id]['selesai']->toDateString())->toBe('2026-01-12')
        ->and($hasil['tugas'][$b->id]['mulai']->toDateString())->toBe('2026-01-09');
});

test('start-finish mengikat akhir penerus pada mulai pendahulu', function () {
    $proyek = proyekJadwal();
    $a = tugasJadwal($proyek, 'A', 1, ['mulai' => '2026-01-12']);
    $b = tugasJadwal($proyek, 'B', 2);

    Ketergantungan::factory()->create([
        'proyek_id' => $proyek->id,
        'pendahulu_id' => $a->id,
        'penerus_id' => $b->id,
        'tipe' => TipeKetergantungan::StartFinish,
        'jeda' => 0,
    ]);

    $hasil = jadwal($proyek);

    // A mulai Senin 12 Jan. B durasi 2 harus selesai >= Senin 12 Jan → mulai Jumat 9 Jan.
    expect($hasil['tugas'][$a->id]['mulai']->toDateString())->toBe('2026-01-12')
        ->and($hasil['tugas'][$b->id]['mulai']->toDateString())->toBe('2026-01-09')
        ->and($hasil['tugas'][$b->id]['selesai']->toDateString())->toBe('2026-01-12');
});

test('hari libur satu kali dan berulang tahunan tidak dihitung sebagai hari kerja', function () {
    $proyek = proyekJadwal();
    HariLibur::factory()->create([
        'proyek_id' => $proyek->id,
        'nama' => 'Libur Kampus',
        'tanggal' => '2026-01-06',
        'berulang' => false,
    ]);
    $a = tugasJadwal($proyek, 'A', 2);

    $hasil = jadwal($proyek);

    // Senin 5 Jan (kerja), Selasa 6 Jan libur, Rabu 7 Jan (kerja).
    expect($hasil['tugas'][$a->id]['mulai']->toDateString())->toBe('2026-01-05')
        ->and($hasil['tugas'][$a->id]['selesai']->toDateString())->toBe('2026-01-07');

    // Libur berulang: proyek mulai pada 17 Agustus 2026 (libur nasional) → mulai 18 Agustus.
    $proyekLain = proyekJadwal(['tanggal_mulai' => '2026-08-17']);
    HariLibur::factory()->create([
        'proyek_id' => $proyekLain->id,
        'nama' => 'Hari Kemerdekaan',
        'tanggal' => '2025-08-17',
        'berulang' => true,
    ]);
    $tugas = tugasJadwal($proyekLain, 'Upacara', 1);

    $hasilLain = jadwal($proyekLain);

    expect($hasilLain['tugas'][$tugas->id]['mulai']->toDateString())->toBe('2026-08-18');
});

test('hari kerja mingguan dapat disesuaikan, misalnya Jumat libur', function () {
    $proyek = proyekJadwal(['hari_kerja' => [1, 2, 3, 4]]);
    $a = tugasJadwal($proyek, 'A', 5);

    $hasil = jadwal($proyek);

    // Senin 5 – Kamis 8 Jan (4 hari), Jumat libur, lanjut Senin 12 Jan.
    expect($hasil['tugas'][$a->id]['selesai']->toDateString())->toBe('2026-01-12');
});

test('durasi dan jadwal tugas induk mengikuti sub-tugasnya', function () {
    $proyek = proyekJadwal();
    $induk = tugasJadwal($proyek, 'Analisis Kebutuhan', 99);
    $anak1 = tugasJadwal($proyek, 'Survei', 2, ['induk_id' => $induk->id]);
    $anak2 = tugasJadwal($proyek, 'Wawancara', 3, ['induk_id' => $induk->id]);

    Ketergantungan::factory()->create([
        'proyek_id' => $proyek->id,
        'pendahulu_id' => $anak1->id,
        'penerus_id' => $anak2->id,
        'tipe' => TipeKetergantungan::FinishStart,
        'jeda' => 0,
    ]);

    $hasil = jadwal($proyek);

    expect($hasil['tugas'][$anak1->id]['mulai']->toDateString())->toBe('2026-01-05')
        ->and($hasil['tugas'][$anak2->id]['selesai']->toDateString())->toBe('2026-01-09')
        ->and($hasil['tugas'][$induk->id]['mulai']->toDateString())->toBe('2026-01-05')
        ->and($hasil['tugas'][$induk->id]['selesai']->toDateString())->toBe('2026-01-09')
        ->and($hasil['tugas'][$induk->id]['durasi'])->toBe(5)
        ->and($hasil['tugas'][$induk->id]['ringkasan'])->toBeTrue();
});

test('critical path menandai jalur terpanjang dan menghitung float tugas lain', function () {
    $proyek = proyekJadwal();
    $a = tugasJadwal($proyek, 'A', 2);
    $b = tugasJadwal($proyek, 'B', 3);
    $c = tugasJadwal($proyek, 'C', 2);
    $d = tugasJadwal($proyek, 'D', 1);

    foreach ([[$a, $b], [$b, $c]] as [$p, $s]) {
        Ketergantungan::factory()->create([
            'proyek_id' => $proyek->id,
            'pendahulu_id' => $p->id,
            'penerus_id' => $s->id,
            'tipe' => TipeKetergantungan::FinishStart,
            'jeda' => 0,
        ]);
    }

    $hasil = jadwal($proyek);

    // A(2) → B(3) → C(2) = 7 hari kerja; selesai Selasa 13 Jan.
    expect($hasil['durasi_hari_kerja'])->toBe(7)
        ->and($hasil['selesai']->toDateString())->toBe('2026-01-13')
        ->and($hasil['tugas'][$a->id]['kritis'])->toBeTrue()
        ->and($hasil['tugas'][$b->id]['kritis'])->toBeTrue()
        ->and($hasil['tugas'][$c->id]['kritis'])->toBeTrue()
        ->and($hasil['tugas'][$d->id]['kritis'])->toBeFalse()
        ->and($hasil['tugas'][$d->id]['float'])->toBe(6);
});

test('mengubah durasi tugas menggeser jadwal penerus dan tanggal selesai proyek', function () {
    $proyek = proyekJadwal();
    $a = tugasJadwal($proyek, 'A', 2);
    $b = tugasJadwal($proyek, 'B', 2);

    Ketergantungan::factory()->create([
        'proyek_id' => $proyek->id,
        'pendahulu_id' => $a->id,
        'penerus_id' => $b->id,
        'tipe' => TipeKetergantungan::FinishStart,
        'jeda' => 0,
    ]);

    $penjadwal = app(PenjadwalProyek::class);
    $penjadwal->sinkronkan($proyek);

    expect($proyek->fresh()->tanggal_selesai->toDateString())->toBe('2026-01-08');

    $a->update(['durasi' => 4]);
    $hasil = $penjadwal->sinkronkan($proyek->fresh());

    // A: 5–8 Jan (4 hari), B: 9 Jan & 12 Jan.
    expect($hasil['tugas'][$b->id]['mulai']->toDateString())->toBe('2026-01-09')
        ->and($hasil['tugas'][$b->id]['selesai']->toDateString())->toBe('2026-01-12')
        ->and($proyek->fresh()->tanggal_selesai->toDateString())->toBe('2026-01-12');
});

test('progres dan status tugas induk serta proyek dihitung berbobot dari durasi sub-tugas', function () {
    $proyek = proyekJadwal();
    $induk = tugasJadwal($proyek, 'Pengembangan', 1);
    $anak1 = tugasJadwal($proyek, 'Backend', 2, [
        'induk_id' => $induk->id,
        'status' => 'selesai',
        'progres' => 100,
    ]);
    $anak2 = tugasJadwal($proyek, 'Frontend', 2, [
        'induk_id' => $induk->id,
        'status' => 'dikerjakan',
        'progres' => 50,
    ]);

    $hasil = jadwal($proyek);

    // (100*2 + 50*2) / 4 = 75%.
    expect($hasil['tugas'][$anak1->id]['progres'])->toBe(100)
        ->and($hasil['tugas'][$anak2->id]['progres'])->toBe(50)
        ->and($hasil['tugas'][$induk->id]['progres'])->toBe(75)
        ->and($hasil['tugas'][$induk->id]['status']->value)->toBe('dikerjakan')
        ->and($hasil['progres'])->toBe(75)
        ->and($hasil['tugas_selesai'])->toBe(1)
        ->and($hasil['tugas_daun'])->toBe(2);
});
