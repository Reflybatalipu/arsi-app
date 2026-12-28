@extends('layouts.app')

@section('title', $tugas->nama)

@section('content')
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('proyek.tugas.index', $proyek) }}" class="text-xs text-ink-3 hover:text-accent">
                <x-fa name="arrow-left" class="mr-1" />Tugas Proyek — {{ $proyek->nama }}
            </a>
            <h1 class="mt-1 flex items-center gap-2 text-xl font-semibold">
                <x-fa name="list-check" class="text-accent" />
                <span class="rounded bg-surface-2 px-1.5 py-0.5 text-sm text-ink-3">{{ $jadwal['wbs'] ?? '-' }}</span>
                {{ $tugas->nama }}
            </h1>
        </div>

        @can('update', $proyek)
            <div class="flex gap-2">
                <a href="{{ route('proyek.tugas.edit', [$proyek, $tugas]) }}" class="btn btn-secondary btn-sm">
                    <x-fa name="pen" /> Ubah
                </a>
                <form method="POST" action="{{ route('proyek.tugas.destroy', [$proyek, $tugas]) }}"
                      onsubmit="return confirm('Hapus tugas ini beserta sub-tugas dan ketergantungannya?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">
                        <x-fa name="trash" /> Hapus
                    </button>
                </form>
            </div>
        @endcan
    </div>

    @include('proyek._tabs', ['aktif' => 'tugas'])

    <div class="card max-w-3xl p-6">
        <dl class="space-y-3 text-sm">
            <div class="flex gap-3">
                <dt class="dt-label"><x-fa name="layer-group" class="text-ink-4" />Tugas Induk</dt>
                <dd>
                    @if ($tugas->induk)
                        <a href="{{ route('proyek.tugas.show', [$proyek, $tugas->induk]) }}" class="font-medium text-accent hover:underline">{{ $tugas->induk->nama }}</a>
                    @else
                        <span class="text-ink-4">— Tugas utama —</span>
                    @endif
                </dd>
            </div>
            <div class="flex gap-3">
                <dt class="dt-label"><x-fa name="calendar-days" class="text-ink-4" />Jadwal Otomatis</dt>
                <dd>
                    @if ($jadwal)
                        {{ $jadwal['mulai']->isoFormat('dddd, D MMM Y') }} → {{ $jadwal['selesai']->isoFormat('dddd, D MMM Y') }}
                        <span class="text-ink-3">({{ $jadwal['durasi'] }} hari kerja)</span>
                        @if ($jadwal['kritis'])
                            <span class="ml-1 inline-flex items-center gap-1 rounded-md bg-red-100 px-1.5 py-0.5 text-[11px] font-semibold text-red-700 dark:bg-red-900/60 dark:text-red-300">
                                <x-fa name="bolt" />Jalur kritis
                            </span>
                        @else
                            <span class="ml-1 text-xs text-ink-4">Float {{ $jadwal['float'] }} hari kerja</span>
                        @endif
                    @else
                        -
                    @endif
                </dd>
            </div>
            <div class="flex gap-3">
                <dt class="dt-label"><x-fa name="hourglass-half" class="text-ink-4" />Durasi Diinput</dt>
                <dd>{{ $tugas->durasi }} hari kerja @if ($jadwal['ringkasan'] ?? false)<span class="text-xs text-ink-4">(diabaikan, mengikuti sub-tugas)</span>@endif</dd>
            </div>
            <div class="flex gap-3">
                <dt class="dt-label"><x-fa name="calendar-day" class="text-ink-4" />Mulai Paling Cepat</dt>
                <dd>{{ $tugas->mulai?->isoFormat('D MMM Y') ?? 'Mengikuti jadwal otomatis' }}</dd>
            </div>
            <div class="flex gap-3">
                <dt class="dt-label"><x-fa name="gauge-high" class="text-ink-4" />Prioritas</dt>
                <dd><x-priority-badge :priority="$tugas->prioritas" /></dd>
            </div>
            <div class="flex gap-3">
                <dt class="dt-label"><x-fa name="palette" class="text-ink-4" />Warna Bar</dt>
                <dd class="flex items-center gap-2">
                    <span class="inline-block h-4 w-8 rounded border border-black/10" style="background-color: {{ $tugas->warna }}"></span>
                    <span class="text-xs text-ink-3">{{ $tugas->warna }}</span>
                </dd>
            </div>
            @if ($tugas->deskripsi)
                <div class="flex gap-3">
                    <dt class="dt-label"><x-fa name="align-left" class="text-ink-4" />Deskripsi</dt>
                    <dd class="whitespace-pre-line">{{ $tugas->deskripsi }}</dd>
                </div>
            @endif
            <div class="flex gap-3">
                <dt class="dt-label"><x-fa name="users" class="text-ink-4" />Anggota</dt>
                <dd>
                    @if ($tugas->anggota->isEmpty())
                        <span class="text-ink-4">Belum ada anggota ditugaskan.</span>
                    @else
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($tugas->anggota as $anggota)
                                <a href="{{ route('proyek.anggota.show', [$proyek, $anggota]) }}"
                                   class="inline-flex items-center gap-1 rounded-md bg-surface-2 px-2 py-0.5 text-xs hover:bg-hover">
                                    <x-fa name="user" class="text-ink-4" />{{ $anggota->nama }}
                                    @if ($anggota->pivot->peran)
                                        <span class="text-ink-4">· {{ $anggota->pivot->peran }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                </dd>
            </div>
        </dl>

        <div class="mt-6 grid grid-cols-1 gap-4 border-t border-line pt-4 sm:grid-cols-2">
            <div>
                <h2 class="mb-2 flex items-center gap-2 text-sm font-semibold"><x-fa name="arrow-right" class="text-ink-4" />Predecessor</h2>
                @if ($tugas->ketergantunganMasuk->isEmpty())
                    <p class="text-xs text-ink-4">Tidak ada predecessor.</p>
                @else
                    <ul class="space-y-1 text-sm">
                        @foreach ($tugas->ketergantunganMasuk as $dep)
                            <li>
                                <a href="{{ route('proyek.tugas.show', [$proyek, $dep->pendahulu]) }}" class="font-medium text-accent hover:underline">{{ $dep->pendahulu->nama }}</a>
                                <span class="text-xs text-ink-3">{{ $dep->tipe->label() }}{{ $dep->jeda !== 0 ? ' (jeda '.$dep->jeda.' hari)' : '' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div>
                <h2 class="mb-2 flex items-center gap-2 text-sm font-semibold"><x-fa name="arrow-left" class="text-ink-4" />Penerus</h2>
                @if ($tugas->ketergantunganKeluar->isEmpty())
                    <p class="text-xs text-ink-4">Tidak ada penerus.</p>
                @else
                    <ul class="space-y-1 text-sm">
                        @foreach ($tugas->ketergantunganKeluar as $dep)
                            <li>
                                <a href="{{ route('proyek.tugas.show', [$proyek, $dep->penerus]) }}" class="font-medium text-accent hover:underline">{{ $dep->penerus->nama }}</a>
                                <span class="text-xs text-ink-3">{{ $dep->tipe->label() }}{{ $dep->jeda !== 0 ? ' (jeda '.$dep->jeda.' hari)' : '' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        @if ($tugas->anakan->isNotEmpty())
            <div class="mt-6 border-t border-line pt-4">
                <h2 class="mb-2 flex items-center gap-2 text-sm font-semibold"><x-fa name="layer-group" class="text-ink-4" />Sub-tugas</h2>
                <ul class="space-y-1 text-sm">
                    @foreach ($tugas->anakan as $anak)
                        <li>
                            <a href="{{ route('proyek.tugas.show', [$proyek, $anak]) }}" class="font-medium text-accent hover:underline">{{ $anak->nama }}</a>
                            <span class="text-xs text-ink-3">· {{ $anak->durasi }} hari kerja</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection
