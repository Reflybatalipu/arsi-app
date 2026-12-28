<?php

use App\Models\AnggotaProyek;
use App\Models\CutiAnggota;
use App\Models\HariLibur;
use App\Models\Ketergantungan;
use App\Models\Proyek;
use App\Models\TugasProyek;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function proyekUji(User $pemilik, array $atribut = []): Proyek
{
    return Proyek::factory()->create([
        'user_id' => $pemilik->id,
        'tanggal_mulai' => '2026-01-05',
        'hari_kerja' => [1, 2, 3, 4, 5],
        ...$atribut,
    ]);
}

test('semua pengguna login dapat melihat daftar proyek dan tamu diarahkan ke login', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik, ['nama' => 'Sistem Informasi Kampus']);

    $this->get(route('proyek.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->roleMahasiswa()->create())
        ->get(route('proyek.index'))
        ->assertOk()
        ->assertSee('Sistem Informasi Kampus');
});

test('pengguna dapat membuat proyek dan proyek baru memakai hari kerja Senin sampai Jumat', function () {
    $user = User::factory()->roleMahasiswa()->create();

    $response = $this->actingAs($user)->post(route('proyek.store'), [
        'nama' => 'Aplikasi Arsip Digital',
        'organisasi' => 'Lab Informatika',
        'deskripsi' => 'Proyek tugas besar semester 5.',
        'tanggal_mulai' => '2026-02-02',
    ]);

    $proyek = Proyek::firstWhere('nama', 'Aplikasi Arsip Digital');

    expect($proyek)->not->toBeNull()
        ->and($proyek->user_id)->toBe($user->id)
        ->and($proyek->hariKerja())->toBe([1, 2, 3, 4, 5]);

    $response->assertRedirect(route('proyek.show', $proyek));
});

test('proyek wajib memiliki nama dan tanggal mulai', function () {
    $this->actingAs(User::factory()->roleMahasiswa()->create())
        ->post(route('proyek.store'), [])
        ->assertSessionHasErrors(['nama', 'tanggal_mulai']);
});

test('hanya pemilik proyek yang dapat mengubah dan menghapus proyek', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $lain = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);

    $this->actingAs($lain)
        ->put(route('proyek.update', $proyek), [
            'nama' => 'Dibajak',
            'tanggal_mulai' => '2026-01-05',
        ])
        ->assertForbidden();

    $this->actingAs($lain)
        ->delete(route('proyek.destroy', $proyek))
        ->assertForbidden();

    $this->actingAs($pemilik)
        ->put(route('proyek.update', $proyek), [
            'nama' => 'Diperbarui',
            'tanggal_mulai' => '2026-01-05',
        ])
        ->assertRedirect(route('proyek.show', $proyek));

    expect($proyek->fresh()->nama)->toBe('Diperbarui');

    $this->actingAs($pemilik)
        ->delete(route('proyek.destroy', $proyek))
        ->assertRedirect(route('proyek.index'));

    $this->assertDatabaseMissing('proyek', ['id' => $proyek->id]);
});

test('pengguna lain tetap dapat melihat halaman proyek, Gantt, PERT, resource chart, dan kalender', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);
    $tugas = TugasProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'Analisis Kebutuhan', 'durasi' => 3]);
    $tugas2 = TugasProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'Desain Sistem', 'durasi' => 2]);
    Ketergantungan::factory()->create([
        'proyek_id' => $proyek->id,
        'pendahulu_id' => $tugas->id,
        'penerus_id' => $tugas2->id,
        'tipe' => 'FS',
        'jeda' => 1,
    ]);
    $anggota = AnggotaProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'Ali Rahman']);
    $tugas->anggota()->attach($anggota->id, ['peran' => 'Project Manager']);

    $pengunjung = User::factory()->roleMahasiswa()->create();

    $this->actingAs($pengunjung)->get(route('proyek.show', $proyek))->assertOk()
        ->assertSee('Analisis Kebutuhan')
        ->assertSee('Desain Sistem')
        ->assertSee('Jalur Kritis');
    $this->actingAs($pengunjung)->get(route('proyek.tugas.index', $proyek))->assertOk()
        ->assertSee('Analisis Kebutuhan')
        ->assertSee('Desain Sistem')
        ->assertSee('Kritis');
    $this->actingAs($pengunjung)->get(route('proyek.tugas.show', [$proyek, $tugas]))->assertOk()->assertSee('Analisis Kebutuhan');
    $this->actingAs($pengunjung)->get(route('proyek.gantt', $proyek))->assertOk()
        ->assertSee('Gantt Chart')
        ->assertSee('Analisis Kebutuhan')
        ->assertSee('Desain Sistem')
        ->assertSee('panah-gantt', false);
    $this->actingAs($pengunjung)->get(route('proyek.pert', $proyek))->assertOk()
        ->assertSee('PERT Chart')
        ->assertSee('Analisis Kebutuhan')
        ->assertSee('Desain Sistem')
        ->assertSee('panah-pert', false);
    $this->actingAs($pengunjung)->get(route('proyek.sumber-daya', $proyek))->assertOk()->assertSee('Ali Rahman');
    $this->actingAs($pengunjung)->get(route('proyek.kalender.edit', $proyek))->assertOk()->assertSee('Kalender Kerja');
    $this->actingAs($pengunjung)->get(route('proyek.anggota.index', $proyek))->assertOk()->assertSee('Ali Rahman');
});

test('pengguna lain tidak dapat mengelola tugas, ketergantungan, anggota, atau kalender proyek', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $lain = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);
    $tugas = TugasProyek::factory()->create(['proyek_id' => $proyek->id]);
    $anggota = AnggotaProyek::factory()->create(['proyek_id' => $proyek->id]);

    $this->actingAs($lain)
        ->post(route('proyek.tugas.store', $proyek), [
            'nama' => 'Tugas Ilegal',
            'durasi' => 1,
            'prioritas' => 'sedang',
            'warna' => '#0067c0',
        ])
        ->assertForbidden();

    $this->actingAs($lain)
        ->delete(route('proyek.tugas.destroy', [$proyek, $tugas]))
        ->assertForbidden();

    $this->actingAs($lain)
        ->post(route('proyek.anggota.store', $proyek), ['nama' => 'Anggota Ilegal'])
        ->assertForbidden();

    $this->actingAs($lain)
        ->put(route('proyek.kalender.update', $proyek), ['hari_kerja' => [1, 2, 3]])
        ->assertForbidden();

    $this->assertEquals([1, 2, 3, 4, 5], $proyek->fresh()->hariKerja());
    $this->assertDatabaseMissing('anggota_proyek', ['nama' => 'Anggota Ilegal']);
});

test('pemilik dapat menambah, mengubah, dan menghapus tugas proyek beserta penugasan anggota', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);
    $anggota = AnggotaProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'Ali']);

    $this->actingAs($pemilik)
        ->post(route('proyek.tugas.store', $proyek), [
            'nama' => 'Analisis Kebutuhan',
            'durasi' => 3,
            'prioritas' => 'tinggi',
            'warna' => '#107c41',
            'anggota' => [$anggota->id],
            'peran' => [$anggota->id => 'Project Manager'],
        ])
        ->assertRedirect(route('proyek.tugas.index', $proyek));

    $tugas = TugasProyek::firstWhere('nama', 'Analisis Kebutuhan');

    expect($tugas)->not->toBeNull()
        ->and($tugas->prioritas->value)->toBe('tinggi')
        ->and($tugas->warna)->toBe('#107c41');

    $this->assertDatabaseHas('penugasan', [
        'tugas_proyek_id' => $tugas->id,
        'anggota_proyek_id' => $anggota->id,
        'peran' => 'Project Manager',
    ]);

    $this->actingAs($pemilik)
        ->put(route('proyek.tugas.update', [$proyek, $tugas]), [
            'nama' => 'Analisis Kebutuhan Sistem',
            'durasi' => 4,
            'prioritas' => 'kritis',
            'warna' => '#0067c0',
            'anggota' => [],
        ])
        ->assertRedirect(route('proyek.tugas.index', $proyek));

    expect($tugas->fresh()->nama)->toBe('Analisis Kebutuhan Sistem')
        ->and($tugas->fresh()->durasi)->toBe(4);
    $this->assertDatabaseCount('penugasan', 0);

    $this->actingAs($pemilik)
        ->delete(route('proyek.tugas.destroy', [$proyek, $tugas]))
        ->assertRedirect(route('proyek.tugas.index', $proyek));

    $this->assertDatabaseMissing('tugas_proyek', ['id' => $tugas->id]);
});

test('tugas proyek tidak dapat dijadikan induk dari sub-tugasnya sendiri', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);
    $induk = TugasProyek::factory()->create(['proyek_id' => $proyek->id]);
    $anak = TugasProyek::factory()->create(['proyek_id' => $proyek->id, 'induk_id' => $induk->id]);

    $this->actingAs($pemilik)
        ->from(route('proyek.tugas.edit', [$proyek, $induk]))
        ->put(route('proyek.tugas.update', [$proyek, $induk]), [
            'nama' => 'Induk',
            'induk_id' => $anak->id,
            'durasi' => 1,
            'prioritas' => 'sedang',
            'warna' => '#0067c0',
        ])
        ->assertSessionHasErrors('induk_id');

    expect($induk->fresh()->induk_id)->toBeNull();
});

test('ketergantungan FS dapat ditambah, diubah, dihapus, dan tanggal selesai proyek ikut dihitung', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);
    $a = TugasProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'A', 'durasi' => 2]);
    $b = TugasProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'B', 'durasi' => 2]);

    $this->actingAs($pemilik)
        ->post(route('proyek.ketergantungan.store', $proyek), [
            'pendahulu_id' => $a->id,
            'penerus_id' => $b->id,
            'tipe' => 'FS',
            'jeda' => 0,
        ])
        ->assertRedirect();

    $dep = Ketergantungan::firstOrFail();

    expect($proyek->fresh()->tanggal_selesai->toDateString())->toBe('2026-01-08');

    // Perubahan durasi tugas pendahulu menggeser jadwal penerus.
    $this->actingAs($pemilik)->put(route('proyek.tugas.update', [$proyek, $a]), [
        'nama' => 'A',
        'durasi' => 4,
        'prioritas' => 'sedang',
        'warna' => '#0067c0',
    ]);

    expect($proyek->fresh()->tanggal_selesai->toDateString())->toBe('2026-01-12');

    $this->actingAs($pemilik)
        ->put(route('proyek.ketergantungan.update', [$proyek, $dep]), [
            'pendahulu_id' => $a->id,
            'penerus_id' => $b->id,
            'tipe' => 'SS',
            'jeda' => 2,
        ])
        ->assertRedirect();

    expect($dep->fresh()->tipe->value)->toBe('SS')
        ->and($dep->fresh()->jeda)->toBe(2);

    $this->actingAs($pemilik)
        ->delete(route('proyek.ketergantungan.destroy', [$proyek, $dep]))
        ->assertRedirect();

    $this->assertDatabaseCount('ketergantungan', 0);
});

test('ketergantungan yang membentuk siklus atau duplikat ditolak', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);
    $a = TugasProyek::factory()->create(['proyek_id' => $proyek->id]);
    $b = TugasProyek::factory()->create(['proyek_id' => $proyek->id]);

    $this->actingAs($pemilik)->post(route('proyek.ketergantungan.store', $proyek), [
        'pendahulu_id' => $a->id,
        'penerus_id' => $b->id,
        'tipe' => 'FS',
        'jeda' => 0,
    ]);

    $this->actingAs($pemilik)
        ->from(route('proyek.show', $proyek))
        ->post(route('proyek.ketergantungan.store', $proyek), [
            'pendahulu_id' => $a->id,
            'penerus_id' => $b->id,
            'tipe' => 'FS',
            'jeda' => 0,
        ])
        ->assertSessionHasErrors('penerus_id');

    $this->actingAs($pemilik)
        ->from(route('proyek.show', $proyek))
        ->post(route('proyek.ketergantungan.store', $proyek), [
            'pendahulu_id' => $b->id,
            'penerus_id' => $a->id,
            'tipe' => 'FS',
            'jeda' => 0,
        ])
        ->assertSessionHasErrors('penerus_id');

    $this->assertDatabaseCount('ketergantungan', 1);
});

test('kalender kerja dapat diatur ulang dan hari libur memengaruhi jadwal serta tanggal selesai', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);
    $tugas = TugasProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'A', 'durasi' => 2]);

    // Jumat libur: Senin–Kamis kerja.
    $this->actingAs($pemilik)
        ->put(route('proyek.kalender.update', $proyek), ['hari_kerja' => [1, 2, 3, 4]])
        ->assertRedirect(route('proyek.kalender.edit', $proyek));

    expect($proyek->fresh()->hariKerja())->toBe([1, 2, 3, 4])
        ->and($proyek->fresh()->tanggal_selesai->toDateString())->toBe('2026-01-06');

    $this->actingAs($pemilik)
        ->put(route('proyek.kalender.update', $proyek), ['hari_kerja' => []])
        ->assertSessionHasErrors('hari_kerja');

    // Kembalikan Senin–Jumat lalu tambah libur Selasa 6 Jan.
    $this->actingAs($pemilik)->put(route('proyek.kalender.update', $proyek), ['hari_kerja' => [1, 2, 3, 4, 5]]);

    $this->actingAs($pemilik)
        ->post(route('proyek.hari-libur.store', $proyek), [
            'nama' => 'Libur Kampus',
            'tanggal' => '2026-01-06',
            'berulang' => '1',
        ])
        ->assertRedirect();

    $libur = HariLibur::firstOrFail();

    expect($libur->berulang)->toBeTrue()
        ->and($proyek->fresh()->tanggal_selesai->toDateString())->toBe('2026-01-07');

    $this->actingAs($pemilik)
        ->delete(route('proyek.hari-libur.destroy', [$proyek, $libur]))
        ->assertRedirect();

    expect($proyek->fresh()->tanggal_selesai->toDateString())->toBe('2026-01-06');
});

test('anggota tim dan cuti pribadi dapat dikelola oleh pemilik proyek', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);

    $this->actingAs($pemilik)
        ->post(route('proyek.anggota.store', $proyek), [
            'nama' => 'Siti Aminah',
            'peran' => 'Programmer',
            'email' => 'siti@example.com',
            'telepon' => '08123456789',
            'biaya_harian' => 250000,
        ])
        ->assertRedirect();

    $anggota = AnggotaProyek::firstWhere('nama', 'Siti Aminah');
    expect($anggota)->not->toBeNull()
        ->and($anggota->peran)->toBe('Programmer');

    $this->actingAs($pemilik)
        ->post(route('proyek.cuti.store', [$proyek, $anggota]), [
            'tanggal_mulai' => '2026-01-06',
            'tanggal_selesai' => '2026-01-07',
            'keterangan' => 'Cuti keluarga',
        ])
        ->assertRedirect();

    $cuti = CutiAnggota::firstOrFail();

    $this->actingAs($pemilik)
        ->get(route('proyek.anggota.show', [$proyek, $anggota]))
        ->assertOk()
        ->assertSee('Siti Aminah')
        ->assertSee('Cuti keluarga');

    $this->actingAs($pemilik)
        ->put(route('proyek.anggota.update', [$proyek, $anggota]), [
            'nama' => 'Siti Aminah Putri',
            'peran' => 'Senior Programmer',
            'email' => 'siti@example.com',
            'telepon' => '08123456789',
            'biaya_harian' => 300000,
        ])
        ->assertRedirect(route('proyek.anggota.show', [$proyek, $anggota]));

    expect($anggota->fresh()->nama)->toBe('Siti Aminah Putri');

    $this->actingAs($pemilik)
        ->delete(route('proyek.cuti.destroy', [$proyek, $anggota, $cuti]))
        ->assertRedirect();

    $this->assertDatabaseCount('cuti_anggota', 0);

    $this->actingAs($pemilik)
        ->delete(route('proyek.anggota.destroy', [$proyek, $anggota]))
        ->assertRedirect(route('proyek.anggota.index', $proyek));

    $this->assertDatabaseCount('anggota_proyek', 0);
});

test('resource chart mendeteksi bentrok dua tugas pada anggota yang sama dan bentrok dengan cuti', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);
    $anggota = AnggotaProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'Ali Rahman']);

    $a = TugasProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'Analisis Sistem', 'durasi' => 3]);
    $b = TugasProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'Implementasi', 'durasi' => 3]);

    $a->anggota()->attach($anggota->id, ['peran' => 'Project Manager']);
    $b->anggota()->attach($anggota->id, ['peran' => 'Programmer']);

    CutiAnggota::factory()->create([
        'anggota_proyek_id' => $anggota->id,
        'tanggal_mulai' => '2026-01-06',
        'tanggal_selesai' => '2026-01-06',
        'keterangan' => 'Cuti',
    ]);

    $this->actingAs($pemilik)
        ->get(route('proyek.sumber-daya', $proyek))
        ->assertOk()
        ->assertSee('Ali Rahman')
        ->assertSee('bentrok')
        ->assertSee('berjalan bersamaan')
        ->assertSee('cuti');

    $this->actingAs($pemilik)
        ->get(route('proyek.show', $proyek))
        ->assertOk()
        ->assertSee('bentrok');
});

test('status dan progres tugas proyek dapat diperbarui serta menolak perubahan langsung pada tugas induk', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);
    $induk = TugasProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'Fase 1', 'durasi' => 1]);
    $anak = TugasProyek::factory()->create([
        'proyek_id' => $proyek->id,
        'induk_id' => $induk->id,
        'nama' => 'Implementasi API',
        'durasi' => 3,
    ]);

    $this->actingAs($pemilik)
        ->patch(route('proyek.tugas.progres', [$proyek, $anak]), [
            'progres' => 60,
        ])
        ->assertRedirect();

    expect($anak->fresh()->progres)->toBe(60)
        ->and($anak->fresh()->status->value)->toBe('dikerjakan');

    $this->actingAs($pemilik)
        ->patch(route('proyek.tugas.progres', [$proyek, $anak]), [
            'status' => 'selesai',
        ])
        ->assertRedirect();

    expect($anak->fresh()->progres)->toBe(100)
        ->and($anak->fresh()->status->value)->toBe('selesai');

    $this->actingAs($pemilik)
        ->from(route('proyek.tugas.show', [$proyek, $induk]))
        ->patch(route('proyek.tugas.progres', [$proyek, $induk]), [
            'progres' => 20,
        ])
        ->assertSessionHasErrors('progres');
});

test('anggota proyek yang dihubungkan ke akun User dapat berkolaborasi pada tugas namun tidak dapat menghapus proyek', function () {
    $pemilik = User::factory()->roleMahasiswa()->create(['kelas' => 'TI-3A']);
    $kolaborator = User::factory()->roleMahasiswa()->create([
        'name' => 'Dina Kolaborator',
        'email' => 'dina@example.com',
        'kelas' => 'TI-3B',
    ]);
    $proyek = proyekUji($pemilik, ['nama' => 'Proyek Lintas Tim', 'kelas' => 'TI-3A']);

    // Pemilik menghubungkan akun kolaborator tanpa menulis ulang nama/email.
    $this->actingAs($pemilik)
        ->post(route('proyek.anggota.store', $proyek), [
            'user_id' => $kolaborator->id,
            'peran' => 'Backend Engineer',
            'biaya_harian' => 200000,
        ])
        ->assertRedirect();

    $anggota = AnggotaProyek::firstWhere('user_id', $kolaborator->id);
    expect($anggota)->not->toBeNull()
        ->and($anggota->nama)->toBe('Dina Kolaborator')
        ->and($anggota->email)->toBe('dina@example.com');

    // Akun yang sama tidak boleh ditambahkan dua kali ke proyek yang sama.
    $this->actingAs($pemilik)
        ->from(route('proyek.anggota.create', $proyek))
        ->post(route('proyek.anggota.store', $proyek), [
            'user_id' => $kolaborator->id,
            'nama' => 'Duplikat',
        ])
        ->assertSessionHasErrors('user_id');

    // Kolaborator dapat menambah tugas dan memperbarui progresnya, serta melihat proyek di berandanya.
    $this->actingAs($kolaborator)
        ->post(route('proyek.tugas.store', $proyek), [
            'nama' => 'Integrasi Pembayaran',
            'durasi' => 2,
            'prioritas' => 'tinggi',
            'progres' => 40,
            'warna' => '#0067c0',
        ])
        ->assertRedirect(route('proyek.tugas.index', $proyek));

    $tugas = TugasProyek::firstWhere('nama', 'Integrasi Pembayaran');
    expect($tugas->progres)->toBe(40)
        ->and($tugas->status->value)->toBe('dikerjakan');

    $this->actingAs($kolaborator)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Proyek Lintas Tim')
        ->assertSee('Integrasi Pembayaran')
        ->assertSee('Kolaborator');

    // Kolaborator tidak boleh menghapus proyek atau mengelola anggota tim.
    $this->actingAs($kolaborator)
        ->delete(route('proyek.destroy', $proyek))
        ->assertForbidden();

    $this->actingAs($kolaborator)
        ->delete(route('proyek.anggota.destroy', [$proyek, $anggota]))
        ->assertForbidden();
});

test('estimasi biaya tugas, anggota, dan total anggaran proyek dihitung dari tarif harian dikali durasi kerja', function () {
    $pemilik = User::factory()->roleMahasiswa()->create();
    $proyek = proyekUji($pemilik);

    $ali = AnggotaProyek::factory()->create([
        'proyek_id' => $proyek->id,
        'nama' => 'Ali',
        'biaya_harian' => 200000,
    ]);
    $siti = AnggotaProyek::factory()->create([
        'proyek_id' => $proyek->id,
        'nama' => 'Siti',
        'biaya_harian' => 150000,
    ]);

    $t1 = TugasProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'Desain DB', 'durasi' => 3]);
    $t2 = TugasProyek::factory()->create(['proyek_id' => $proyek->id, 'nama' => 'Uji Coba', 'durasi' => 2]);

    $t1->anggota()->attach([$ali->id, $siti->id]); // (200k + 150k) * 3 = 1.050.000
    $t2->anggota()->attach([$siti->id]);           // 150k * 2 = 300.000 -> total 1.350.000

    $this->actingAs($pemilik)
        ->get(route('proyek.show', $proyek))
        ->assertOk()
        ->assertSee('Rp 1.350.000');

    $this->actingAs($pemilik)
        ->get(route('proyek.tugas.index', $proyek))
        ->assertOk()
        ->assertSee('Rp 1.050.000')
        ->assertSee('Rp 300.000');

    $this->actingAs($pemilik)
        ->get(route('proyek.sumber-daya', $proyek))
        ->assertOk()
        ->assertSee('Rp 1.350.000')
        ->assertSee('Rp 750.000')
        ->assertSee('Rp 600.000');
});

test('proyek berlingkup kelas hanya dapat dilihat oleh mahasiswa sekelas, pemilik, atau kolaborator', function () {
    $pemilik = User::factory()->roleMahasiswa()->create(['kelas' => 'TI-3A']);
    $sekelas = User::factory()->roleMahasiswa()->create(['kelas' => 'TI-3A']);
    $bedaKelas = User::factory()->roleMahasiswa()->create(['kelas' => 'TI-3B']);

    $proyekKelas = proyekUji($pemilik, ['nama' => 'Proyek Internal TI-3A', 'kelas' => 'TI-3A']);

    $this->actingAs($sekelas)
        ->get(route('proyek.index'))
        ->assertOk()
        ->assertSee('Proyek Internal TI-3A');

    $this->actingAs($sekelas)
        ->get(route('proyek.show', $proyekKelas))
        ->assertOk();

    $this->actingAs($bedaKelas)
        ->get(route('proyek.index'))
        ->assertOk()
        ->assertDontSee('Proyek Internal TI-3A');

    $this->actingAs($bedaKelas)
        ->get(route('proyek.show', $proyekKelas))
        ->assertForbidden();
});
