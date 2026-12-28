@extends('layouts.app')

@section('title', $proyek->nama)

@section('content')
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('proyek.index') }}" class="text-xs text-ink-3 hover:text-accent">
                <x-fa name="arrow-left" class="mr-1" />Semua Proyek
            </a>
            <h1 class="mt-1 flex items-center gap-2 text-2xl font-bold tracking-tight">
                <x-fa name="folder-open" class="text-accent" />{{ $proyek->nama }}
            </h1>
            <p class="text-sm text-ink-3">
                <x-fa name="building" class="mr-1" />{{ $proyek->organisasi ?: 'Tanpa organisasi' }}
                <span class="mx-1">·</span>
                <x-fa name="users-rectangle" class="mr-1" />{{ $proyek->kelas ? 'Kelas '.$proyek->kelas : 'Lintas Kelas' }}
                <span class="mx-1">·</span>
                <x-fa name="user" class="mr-1" />{{ $proyek->user->name }}
                <span class="mx-1">·</span>
                <x-fa name="calendar-day" class="mr-1" />{{ $proyek->tanggal_mulai->isoFormat('D MMM Y') }}
                <span class="mx-1">→</span>
                {{ $hasil['siklik'] ? ($proyek->tanggal_selesai?->isoFormat('D MMM Y') ?? '-') : $hasil['selesai']->isoFormat('D MMM Y') }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('proyek.gantt', $proyek) }}" class="btn btn-secondary btn-sm">
                <x-fa name="chart-gantt" /> Gantt
            </a>
            @can('kelolaProyek', $proyek)
                <a href="{{ route('proyek.edit', $proyek) }}" class="btn btn-secondary">
                    <x-fa name="pen" /> Ubah
                </a>
            @endcan
            @can('delete', $proyek)
                <form method="POST" action="{{ route('proyek.destroy', $proyek) }}"
                      onsubmit="return confirm('Hapus proyek ini beserta seluruh isinya?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <x-fa name="trash" /> Hapus
                    </button>
                </form>
            @endcan
        </div>
    </div>

    @include('proyek._tabs', ['aktif' => 'ringkasan'])

    @if ($hasil['siklik'])
        <div class="mb-6 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/60 dark:text-red-200">
            <x-fa name="triangle-exclamation" class="mt-0.5 text-red-600 dark:text-red-400" />
            <div>
                <p class="font-medium">Jadwal tidak dapat dihitung.</p>
                <p class="text-xs">Terdapat siklus pada ketergantungan atau struktur sub-tugas. Hapus ketergantungan yang membentuk lingkaran.</p>
            </div>
        </div>
    @endif

    {{-- Statistik proyek --}}
    <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        <x-stat-card label="Durasi Proyek" :value="($hasil['durasi_hari_kerja'] ?: 0).' hari kerja'" tone="blue" icon="clock" />
        <x-stat-card label="Selesai (otomatis)" :value="$hasil['siklik'] ? '-' : $hasil['selesai']->isoFormat('D MMM Y')" tone="green" icon="flag-checkered" />
        <x-stat-card label="Progres Proyek" :value="($hasil['progres'] ?? 0).'%'" tone="blue" icon="bars-progress" />
        <x-stat-card label="Tugas Proyek" :value="($hasil['tugas_selesai'] ?? 0).'/'.$daftarTugas->count()" tone="indigo" icon="list-check" />
        <x-stat-card label="Estimasi Biaya" :value="'Rp '.number_format((float) ($analisis['total_biaya'] ?? 0), 0, ',', '.')" tone="violet" icon="money-bill-wave" />
        <x-stat-card label="Bentrok Tim" :value="$analisis['jumlah_bentrok']" :tone="$analisis['jumlah_bentrok'] > 0 ? 'red' : 'gray'" icon="triangle-exclamation" />
    </div>

    <section class="card mb-6 p-4">
        <div class="mb-1.5 flex items-center justify-between text-xs">
            <span class="font-semibold uppercase tracking-wide text-ink-3">
                <x-fa name="bars-progress" class="mr-1 text-accent" />Progres Penyelesaian Proyek
            </span>
            <span class="font-semibold text-ink">
                {{ $hasil['progres'] ?? 0 }}% · {{ $hasil['tugas_selesai'] ?? 0 }} dari {{ $hasil['tugas_daun'] ?? 0 }} tugas kerja selesai
            </span>
        </div>
        <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface-2">
            <div class="h-full rounded-full transition-all {{ ($hasil['progres'] ?? 0) >= 100 ? 'bg-emerald-600' : 'bg-accent' }}"
                 style="width: {{ $hasil['progres'] ?? 0 }}%;"></div>
        </div>
    </section>

    @if ($proyek->deskripsi)
        <section class="card mb-6 p-4 sm:p-5">
            <h2 class="panel-judul mb-2"><x-fa name="align-left" /> Deskripsi Proyek</h2>
            <p class="whitespace-pre-line text-sm text-ink-2">{{ $proyek->deskripsi }}</p>
        </section>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Jalur kritis --}}
        <section class="card p-4 sm:p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="panel-judul"><x-fa name="bolt" /> Jalur Kritis</h2>
                <span class="text-xs text-ink-4">Durasi total {{ $hasil['durasi_hari_kerja'] }} hari kerja</span>
            </div>

            @php
                $tugasKritis = collect($hasil['urutan'])->filter(fn ($baris) => ($hasil['tugas'][$baris['id']]['kritis'] ?? false));
            @endphp

            @if ($daftarTugas->isEmpty())
                <p class="text-sm text-ink-3">
                    <x-fa name="inbox" class="mr-1 text-ink-4" />Belum ada tugas. Tambahkan tugas untuk melihat jalur kritis.
                </p>
            @elseif ($tugasKritis->isEmpty())
                <p class="text-sm text-ink-3">Belum ada jalur kritis yang terdeteksi.</p>
            @else
                <p class="mb-3 text-xs text-ink-3">
                    <x-fa name="circle-info" class="mr-1" />Tugas di jalur ini menentukan durasi proyek. Jika salah satunya telat, proyek ikut telat.
                </p>
                <ol class="space-y-2">
                    @foreach ($tugasKritis as $baris)
                        @php
                            $tugas = $daftarTugas[$baris['id']] ?? null;
                            $jadwal = $hasil['tugas'][$baris['id']] ?? null;
                        @endphp
                        @if ($tugas && $jadwal)
                            <li class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-red-200 bg-red-50/60 px-3 py-2 text-sm dark:border-red-900/70 dark:bg-red-950/30">
                                <span class="flex min-w-0 items-center gap-2">
                                    <span class="rounded bg-red-100 px-1.5 py-0.5 text-[11px] font-semibold text-red-700 dark:bg-red-900/60 dark:text-red-300">{{ $baris['wbs'] }}</span>
                                    <a href="{{ route('proyek.tugas.show', [$proyek, $tugas]) }}" class="truncate font-medium hover:underline">{{ $tugas->nama }}</a>
                                </span>
                                <span class="text-xs text-ink-3">
                                    {{ $jadwal['mulai']->isoFormat('D MMM') }}–{{ $jadwal['selesai']->isoFormat('D MMM') }}
                                    · {{ $jadwal['durasi'] }} hari
                                </span>
                            </li>
                        @endif
                    @endforeach
                </ol>
            @endif
        </section>

        {{-- Tim & bentrok --}}
        <section class="card p-4 sm:p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="panel-judul"><x-fa name="users-gear" /> Tim &amp; Beban Kerja</h2>
                <a href="{{ route('proyek.sumber-daya', $proyek) }}" class="chip">
                    <x-fa name="chart-column" /> Resource Chart
                </a>
            </div>

            @if ($daftarAnggota->isEmpty())
                <p class="text-sm text-ink-3">
                    <x-fa name="user-plus" class="mr-1 text-ink-4" />Belum ada anggota tim.
                    @can('kelolaProyek', $proyek)
                        <a href="{{ route('proyek.anggota.create', $proyek) }}" class="font-medium text-accent hover:underline">Tambah anggota</a>
                    @endcan
                </p>
            @else
                <p class="mb-2 text-xs text-ink-3">
                    <x-fa name="money-bill-wave" class="mr-1 text-ink-4" />Estimasi anggaran sumber daya:
                    <span class="font-semibold text-ink">Rp {{ number_format((float) ($analisis['total_biaya'] ?? 0), 0, ',', '.') }}</span>
                    ({{ $analisis['total_hari_orang'] ?? 0 }} hari-orang)
                </p>
                <ul class="mb-3 flex flex-wrap gap-2">
                    @foreach ($daftarAnggota as $anggota)
                        <li>
                            <a href="{{ route('proyek.anggota.show', [$proyek, $anggota]) }}"
                               class="inline-flex items-center gap-1.5 rounded-md border border-line bg-surface-2 px-2 py-1 text-xs text-ink-2 hover:bg-hover">
                                <x-fa name="{{ $anggota->user_id ? 'user-check' : 'user' }}" class="{{ $anggota->user_id ? 'text-accent' : 'text-ink-4' }}" />{{ $anggota->nama }}
                                @if ($anggota->peran)
                                    <span class="text-ink-4">· {{ $anggota->peran }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($analisis['jumlah_bentrok'] > 0)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                    <p class="mb-1 flex items-center gap-1.5 font-semibold">
                        <x-fa name="triangle-exclamation" /> {{ $analisis['jumlah_bentrok'] }} bentrok terdeteksi
                    </p>
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($analisis['bentrok'] as $bentrok)
                            <li>{{ $bentrok['pesan'] }}</li>
                        @endforeach
                    </ul>
                </div>
            @elseif ($daftarAnggota->isNotEmpty())
                <div class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200">
                    <x-fa name="circle-check" /> Tidak ada bentrok jadwal anggota tim.
                </div>
            @endif
        </section>
    </div>

    {{-- Ketergantungan antar tugas --}}
    <section class="card mt-6 p-4 sm:p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="panel-judul"><x-fa name="arrows-left-right" /> Ketergantungan Antar Tugas</h2>
            <span class="text-xs text-ink-4">FS · SS · FF · SF dengan jeda dalam hari kerja</span>
        </div>

        @can('update', $proyek)
            @if ($daftarTugas->count() >= 2)
                <form method="POST" action="{{ route('proyek.ketergantungan.store', $proyek) }}"
                      class="mb-4 grid grid-cols-1 gap-3 rounded-lg border border-line bg-surface-2/60 p-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                    @csrf
                    <div class="lg:col-span-3">
                        <label for="pendahulu_id" class="label"><x-fa name="arrow-right" class="text-ink-4" />Pendahulu</label>
                        <select name="pendahulu_id" id="pendahulu_id" required class="input cursor-pointer">
                            <option value="">Pilih tugas...</option>
                            @foreach ($hasil['urutan'] as $baris)
                                @php $tugas = $daftarTugas[$baris['id']] ?? null; @endphp
                                @if ($tugas)
                                    <option value="{{ $tugas->id }}" @selected((string) old('pendahulu_id') === (string) $tugas->id)>
                                        {{ $baris['wbs'] }} {{ $tugas->nama }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <label for="penerus_id" class="label"><x-fa name="arrow-left" class="text-ink-4" />Penerus</label>
                        <select name="penerus_id" id="penerus_id" required class="input cursor-pointer">
                            <option value="">Pilih tugas...</option>
                            @foreach ($hasil['urutan'] as $baris)
                                @php $tugas = $daftarTugas[$baris['id']] ?? null; @endphp
                                @if ($tugas)
                                    <option value="{{ $tugas->id }}" @selected((string) old('penerus_id') === (string) $tugas->id)>
                                        {{ $baris['wbs'] }} {{ $tugas->nama }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <label for="tipe" class="label"><x-fa name="link" class="text-ink-4" />Tipe</label>
                        <select name="tipe" id="tipe" required class="input cursor-pointer">
                            @foreach (\App\Enums\TipeKetergantungan::cases() as $tipe)
                                <option value="{{ $tipe->value }}" title="{{ $tipe->deskripsi() }}" @selected(old('tipe', 'FS') === $tipe->value)>
                                    {{ $tipe->value }} · {{ $tipe->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-1">
                        <label for="jeda" class="label"><x-fa name="hourglass-half" class="text-ink-4" />Jeda</label>
                        <input type="number" name="jeda" id="jeda" value="{{ old('jeda', 0) }}" min="-365" max="365" class="input">
                    </div>
                    <div class="lg:col-span-2">
                        <button type="submit" class="btn btn-primary w-full">
                            <x-fa name="plus" /> Tambah
                        </button>
                    </div>
                    <p class="text-xs text-ink-4 lg:col-span-12">
                        <x-fa name="circle-info" class="mr-1" />Contoh: SS dengan jeda 3 berarti penerus mulai 3 hari kerja setelah pendahulu mulai. Jeda negatif mempercepat (lead).
                    </p>
                </form>
            @else
                <p class="mb-4 text-sm text-ink-3">
                    <x-fa name="circle-info" class="mr-1 text-ink-4" />Minimal dua tugas diperlukan untuk membuat ketergantungan.
                </p>
            @endif
        @endcan

        @if ($ketergantungan->isEmpty())
            <p class="text-sm text-ink-3">
                <x-fa name="inbox" class="mr-1 text-ink-4" />Belum ada ketergantungan antar tugas.
            </p>
        @else
            <div class="space-y-2">
                @foreach ($ketergantungan as $dep)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-line bg-surface px-3 py-2 text-sm">
                        <div class="flex min-w-0 flex-wrap items-center gap-2">
                            <span class="truncate font-medium">{{ $dep->pendahulu?->nama ?? '-' }}</span>
                            <span class="inline-flex items-center gap-1 rounded-md bg-accent-soft px-2 py-0.5 text-[11px] font-semibold text-accent">
                                <x-fa name="arrow-right" />{{ $dep->tipe->label() }}{{ $dep->jeda !== 0 ? ' '.($dep->jeda > 0 ? '+' : '').$dep->jeda.' hari' : '' }}
                            </span>
                            <span class="truncate font-medium">{{ $dep->penerus?->nama ?? '-' }}</span>
                        </div>

                        @can('update', $proyek)
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('proyek.ketergantungan.update', [$proyek, $dep]) }}"
                                      class="flex flex-wrap items-center gap-1.5">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="pendahulu_id" value="{{ $dep->pendahulu_id }}">
                                    <input type="hidden" name="penerus_id" value="{{ $dep->penerus_id }}">
                                    <select name="tipe" class="input w-auto cursor-pointer py-1 text-xs">
                                        @foreach (\App\Enums\TipeKetergantungan::cases() as $tipe)
                                            <option value="{{ $tipe->value }}" @selected($dep->tipe === $tipe)>{{ $tipe->value }}</option>
                                        @endforeach
                                    </select>
                                    <input type="number" name="jeda" value="{{ $dep->jeda }}" min="-365" max="365"
                                           class="input w-20 py-1 text-xs" title="Jeda (hari kerja)">
                                    <button type="submit" class="btn btn-secondary btn-sm" title="Simpan perubahan">
                                        <x-fa name="floppy-disk" />
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('proyek.ketergantungan.destroy', [$proyek, $dep]) }}"
                                      onsubmit="return confirm('Hapus ketergantungan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" title="Hapus ketergantungan">
                                        <x-fa name="trash" />
                                    </button>
                                </form>
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
