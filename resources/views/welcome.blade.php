<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Manajemen Tugas — Tugas Kuliah, Agenda, &amp; Penjadwalan Proyek</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-mica text-ink flex flex-col">
    <header class="sticky top-0 z-30 border-b border-stroke bg-surface/80 backdrop-blur-xl">
        <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-2 font-semibold text-accent">
                <x-fa name="clipboard-check" class="text-lg" />
                <span>Manajemen Tugas</span>
            </a>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">
                    <x-fa name="right-to-bracket" /> Masuk
                </a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">
                    <x-fa name="user-plus" /> Daftar Akun
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto flex-1 w-full max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        {{-- Hero --}}
        <section class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <span class="inline-flex items-center gap-1.5 rounded-md bg-accent-soft px-3 py-1 text-xs font-semibold text-accent">
                    <x-fa name="graduation-cap" /> Ruang Kerja Akademik Mahasiswa &amp; Ketua Tingkat
                </span>

                <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">
                    Kelola Tugas Kuliah, Agenda Pribadi, dan Proyek Tim dalam Satu Garis Waktu
                </h1>

                <p class="mt-3 max-w-2xl text-base text-ink-2">
                    Dirancang untuk perkuliahan kolaboratif: pantau tugas per kelas, terima pengingat tenggat otomatis,
                    serta susun jadwal proyek lengkap dengan WBS, Gantt Chart, PERT, jalur kritis (CPM), dan estimasi anggaran tim.
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ route('register') }}" class="btn btn-primary">
                        <x-fa name="rocket" /> Mulai Sekarang
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-secondary">
                        <x-fa name="right-to-bracket" /> Sudah Punya Akun
                    </a>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-ink-3">
                    <span class="flex items-center gap-1.5">
                        <x-fa name="circle-check" class="text-emerald-600 dark:text-emerald-400" /> Lingkup per kelas &amp; angkatan
                    </span>
                    <span class="flex items-center gap-1.5">
                        <x-fa name="circle-check" class="text-emerald-600 dark:text-emerald-400" /> Kolaborasi anggota tim terdaftar
                    </span>
                    <span class="flex items-center gap-1.5">
                        <x-fa name="circle-check" class="text-emerald-600 dark:text-emerald-400" /> Mode terang &amp; gelap otomatis
                    </span>
                </div>
            </div>

            {{-- Ilustrasi ringkasan jadwal --}}
            <div class="lg:col-span-5">
                <div class="card overflow-hidden p-5">
                    <div class="mb-4 flex items-center justify-between border-b border-line pb-3">
                        <span class="panel-judul">
                            <x-fa name="chart-gantt" class="text-accent" /> Pratinjau Garis Waktu
                        </span>
                        <span class="rounded-md bg-accent-soft px-2 py-0.5 text-[11px] font-medium text-accent">
                            Tersinkron Otomatis
                        </span>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div class="rounded-lg border border-line bg-surface-2 p-3">
                            <div class="mb-1.5 flex items-center justify-between">
                                <span class="font-semibold text-ink">1.1 Analisis &amp; Desain Sistem</span>
                                <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300">Selesai · 100%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-hover">
                                <div class="h-full w-full rounded-full bg-emerald-600"></div>
                            </div>
                        </div>

                        <div class="rounded-lg border border-line bg-surface-2 p-3">
                            <div class="mb-1.5 flex items-center justify-between">
                                <span class="flex items-center gap-1.5 font-semibold text-ink">
                                    1.2 Implementasi Modul Inti
                                    <span class="inline-flex items-center gap-1 rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-semibold text-red-700 dark:bg-red-900/60 dark:text-red-300">
                                        <x-fa name="bolt" /> Kritis
                                    </span>
                                </span>
                                <span class="text-ink-3">65%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-hover">
                                <div class="h-full w-[65%] rounded-full bg-accent"></div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                            <span class="flex items-center gap-2 font-medium">
                                <x-fa name="bell" /> Tugas Basis Data · Kelas TI-3A
                            </span>
                            <span class="text-[11px] font-semibold">12 jam lagi</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 4 Pilar Fitur --}}
        <section class="mt-12 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <article class="card p-5">
                <span class="mb-3 flex h-10 w-10 items-center justify-center rounded-md bg-accent-soft text-accent">
                    <x-fa name="list-check" />
                </span>
                <h2 class="text-sm font-semibold">Tugas Kuliah per Kelas</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-3">
                    Ketua Tingkat membagikan tugas sesuai kelas/angkatan, sementara mahasiswa memantau prioritas otomatis dan menandai penyelesaian masing-masing.
                </p>
            </article>

            <article class="card p-5">
                <span class="mb-3 flex h-10 w-10 items-center justify-center rounded-md bg-indigo-500/10 text-indigo-600 dark:bg-indigo-400/15 dark:text-indigo-300">
                    <x-fa name="calendar-days" />
                </span>
                <h2 class="text-sm font-semibold">Agenda &amp; Rekomendasi Pintar</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-3">
                    Catat jadwal organisasi dan rencana pribadi dengan pengingat H-5 jam, penyelesaian otomatis, serta urutan rekomendasi pengerjaan.
                </p>
            </article>

            <article class="card p-5">
                <span class="mb-3 flex h-10 w-10 items-center justify-center rounded-md bg-emerald-500/10 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300">
                    <x-fa name="diagram-project" />
                </span>
                <h2 class="text-sm font-semibold">Gantt, PERT &amp; Jalur Kritis</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-3">
                    Susun WBS bertingkat, relasi FS/SS/FF/SF dengan jeda hari kerja, kalender libur nasional, dan pelacakan progres 0–100%.
                </p>
            </article>

            <article class="card p-5">
                <span class="mb-3 flex h-10 w-10 items-center justify-center rounded-md bg-violet-500/10 text-violet-600 dark:bg-violet-400/15 dark:text-violet-300">
                    <x-fa name="users-gear" />
                </span>
                <h2 class="text-sm font-semibold">Kolaborasi Tim &amp; Anggaran</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-3">
                    Hubungkan akun kolaborator, deteksi bentrok jadwal maupun cuti anggota pada Resource Chart, dan hitung estimasi biaya proyek.
                </p>
            </article>
        </section>
    </main>

    <footer class="border-t border-line bg-surface/60 py-4 text-center text-xs text-ink-4">
        Manajemen Tugas Akademik &amp; Penjadwalan Proyek
    </footer>
</body>
</html>
