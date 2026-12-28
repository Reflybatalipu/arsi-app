<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AnggotaProyekController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CutiAnggotaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GanttController;
use App\Http\Controllers\HariLiburController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\KetergantunganController;
use App\Http\Controllers\PertController;
use App\Http\Controllers\ProyekController;
use App\Http\Controllers\SumberDayaController;
use App\Http\Controllers\TugasController;
use App\Http\Controllers\TugasProyekController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : view('welcome');
});

// Guest routes.
Route::middleware('guest')->group(function () {
    Route::get('/registrasi', [AuthController::class, 'create'])->name('register');
    Route::post('/registrasi', [AuthController::class, 'store'])->name('register.store');

    Route::get('/masuk', [AuthController::class, 'login'])->name('login');
    Route::post('/masuk', [AuthController::class, 'authenticate'])
        ->middleware('throttle:login')
        ->name('login.attempt');
});

// Authenticated routes.
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'destroy'])->name('logout');
    Route::put('/profil/kelas', [AuthController::class, 'perbaruiKelas'])->name('profil.kelas.update');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('tugas', TugasController::class)->parameters(['tugas' => 'tugas']);
    Route::post('/tugas/{tugas}/selesai', [TugasController::class, 'tandaiSelesai'])->name('tugas.selesai');

    Route::resource('agenda', AgendaController::class);

    // Modul Proyek (penjadwalan proyek: Gantt, PERT, ketergantungan, tim, kalender).
    Route::resource('proyek', ProyekController::class)->parameters(['proyek' => 'proyek']);
    Route::resource('proyek.tugas', TugasProyekController::class)->parameters(['proyek' => 'proyek', 'tugas' => 'tugas']);
    Route::patch('/proyek/{proyek}/tugas/{tugas}/progres', [TugasProyekController::class, 'perbaruiProgres'])->name('proyek.tugas.progres');
    Route::resource('proyek.anggota', AnggotaProyekController::class)->parameters(['proyek' => 'proyek', 'anggota' => 'anggota']);

    Route::get('/proyek/{proyek}/gantt', [GanttController::class, 'show'])->name('proyek.gantt');
    Route::get('/proyek/{proyek}/pert', [PertController::class, 'show'])->name('proyek.pert');
    Route::get('/proyek/{proyek}/sumber-daya', [SumberDayaController::class, 'show'])->name('proyek.sumber-daya');

    Route::get('/proyek/{proyek}/kalender', [KalenderController::class, 'edit'])->name('proyek.kalender.edit');
    Route::put('/proyek/{proyek}/kalender', [KalenderController::class, 'update'])->name('proyek.kalender.update');
    Route::post('/proyek/{proyek}/hari-libur', [HariLiburController::class, 'store'])->name('proyek.hari-libur.store');
    Route::delete('/proyek/{proyek}/hari-libur/{hariLibur}', [HariLiburController::class, 'destroy'])->name('proyek.hari-libur.destroy');

    Route::post('/proyek/{proyek}/ketergantungan', [KetergantunganController::class, 'store'])->name('proyek.ketergantungan.store');
    Route::put('/proyek/{proyek}/ketergantungan/{ketergantungan}', [KetergantunganController::class, 'update'])->name('proyek.ketergantungan.update');
    Route::delete('/proyek/{proyek}/ketergantungan/{ketergantungan}', [KetergantunganController::class, 'destroy'])->name('proyek.ketergantungan.destroy');

    Route::post('/proyek/{proyek}/anggota/{anggota}/cuti', [CutiAnggotaController::class, 'store'])->name('proyek.cuti.store');
    Route::delete('/proyek/{proyek}/anggota/{anggota}/cuti/{cuti}', [CutiAnggotaController::class, 'destroy'])->name('proyek.cuti.destroy');
});
