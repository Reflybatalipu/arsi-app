@extends('layouts.app')

@section('title', 'Proyek')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="flex items-center gap-2 text-xl font-semibold">
                <x-fa name="diagram-project" class="text-accent" />Proyek
            </h1>
            <p class="text-sm text-ink-3">Kelola proyek dengan jadwal kerja, Gantt, ketergantungan, anggaran, dan tim.</p>
        </div>

        <a href="{{ route('proyek.create') }}" class="btn btn-primary">
            <x-fa name="plus" /> Proyek Baru
        </a>
    </div>

    <div class="mb-6 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('proyek.index') }}" class="chip {{ request('lingkup') === null ? 'chip-aktif' : '' }}">
            <x-fa name="layer-group" /> Semua Akses
        </a>
        <a href="{{ route('proyek.index', ['lingkup' => 'saya']) }}" class="chip {{ request('lingkup') === 'saya' ? 'chip-aktif' : '' }}">
            <x-fa name="user-check" /> Proyek Saya &amp; Tim
        </a>
        @if (auth()->user()->kelas)
            <a href="{{ route('proyek.index', ['lingkup' => 'kelas']) }}" class="chip {{ request('lingkup') === 'kelas' ? 'chip-aktif' : '' }}">
                <x-fa name="users-rectangle" /> Kelas {{ auth()->user()->kelas }}
            </a>
        @endif
    </div>

    @if ($proyek->isEmpty())
        <div class="card p-8 text-center text-sm text-ink-3">
            <x-fa name="folder-open" class="mr-1 text-lg text-ink-4" />
            <p class="mb-3">Belum ada proyek. Buat proyek pertamamu untuk mulai menjadwalkan.</p>
            <a href="{{ route('proyek.create') }}" class="btn btn-primary btn-sm">
                <x-fa name="plus" /> Buat Proyek
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($proyek as $item)
                <div class="card flex flex-col p-4 transition hover:bg-surface-2">
                    <div class="mb-2 flex items-start justify-between gap-2">
                        <a href="{{ route('proyek.show', $item) }}"
                           class="flex min-w-0 items-center gap-2 font-semibold text-ink hover:text-accent">
                            <x-fa name="folder-open" class="shrink-0 text-accent" />
                            <span class="truncate">{{ $item->nama }}</span>
                        </a>
                        @if (auth()->id() === $item->user_id)
                            <span class="shrink-0 rounded-md bg-accent-soft px-2 py-0.5 text-[11px] font-medium text-accent">
                                <x-fa name="user-pen" class="mr-1" />Milikmu
                            </span>
                        @elseif (! empty($item->sebagai_kolaborator))
                            <span class="shrink-0 rounded-md bg-emerald-100 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300">
                                <x-fa name="user-check" class="mr-1" />Kolaborator
                            </span>
                        @endif
                    </div>

                    <p class="mb-1 text-xs text-ink-3">
                        <x-fa name="building" class="mr-1" />{{ $item->organisasi ?: 'Tanpa organisasi' }}
                        <span class="mx-1">·</span>
                        <x-fa name="users-rectangle" class="mr-1" />{{ $item->kelas ? 'Kelas '.$item->kelas : 'Lintas Kelas' }}
                    </p>

                    @if ($item->deskripsi)
                        <p class="mb-3 line-clamp-2 text-sm text-ink-2">{{ $item->deskripsi }}</p>
                    @else
                        <div class="mb-3"></div>
                    @endif

                    <dl class="mb-3 space-y-1.5 text-xs text-ink-2">
                        <div class="flex items-center gap-2">
                            <dt class="w-20 shrink-0 text-ink-4"><x-fa name="calendar-day" class="mr-1" />Mulai</dt>
                            <dd>{{ $item->tanggal_mulai?->isoFormat('D MMM Y') ?? '-' }}</dd>
                        </div>
                        <div class="flex items-center gap-2">
                            <dt class="w-20 shrink-0 text-ink-4"><x-fa name="flag-checkered" class="mr-1" />Selesai</dt>
                            <dd>{{ $item->tanggal_selesai?->isoFormat('D MMM Y') ?? 'Dihitung otomatis' }}</dd>
                        </div>
                        <div class="flex items-center gap-2">
                            <dt class="w-20 shrink-0 text-ink-4"><x-fa name="user" class="mr-1" />Pemilik</dt>
                            <dd class="truncate">{{ $item->user->name }}</dd>
                        </div>
                    </dl>

                    <div class="mb-4 flex flex-wrap gap-2 text-[11px]">
                        <span class="inline-flex items-center gap-1 rounded-md bg-surface-2 px-2 py-1 text-ink-2">
                            <x-fa name="list-check" />{{ $item->tugas_proyek_count }} tugas
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-md bg-surface-2 px-2 py-1 text-ink-2">
                            <x-fa name="users" />{{ $item->anggota_count }} anggota
                        </span>
                    </div>

                    <div class="mt-auto flex items-center gap-2 border-t border-line pt-3">
                        <a href="{{ route('proyek.show', $item) }}" class="btn btn-primary btn-sm">
                            <x-fa name="arrow-right-to-bracket" /> Buka
                        </a>
                        @can('kelolaProyek', $item)
                            <a href="{{ route('proyek.edit', $item) }}" class="btn btn-secondary btn-sm">
                                <x-fa name="pen" /> Ubah
                            </a>
                        @endcan
                        @can('delete', $item)
                            <form method="POST" action="{{ route('proyek.destroy', $item) }}"
                                  onsubmit="return confirm('Hapus proyek ini beserta seluruh tugas dan anggotanya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <x-fa name="trash" /> Hapus
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $proyek->links() }}
        </div>
    @endif
@endsection
