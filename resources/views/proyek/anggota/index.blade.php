@extends('layouts.app')

@section('title', 'Anggota Tim — '.$proyek->nama)

@section('content')
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('proyek.show', $proyek) }}" class="text-xs text-ink-3 hover:text-accent">
                <x-fa name="arrow-left" class="mr-1" />{{ $proyek->nama }}
            </a>
            <h1 class="mt-1 flex items-center gap-2 text-xl font-semibold">
                <x-fa name="users" class="text-accent" />Anggota Tim
            </h1>
            <p class="text-sm text-ink-3">
                Resource proyek: kolaborator akun, peran, tarif harian, dan rekap anggaran
                (Total Rp {{ number_format((float) ($analisis['total_biaya'] ?? 0), 0, ',', '.') }}).
            </p>
        </div>

        @can('kelolaProyek', $proyek)
            <a href="{{ route('proyek.anggota.create', $proyek) }}" class="btn btn-primary">
                <x-fa name="user-plus" /> Tambah Anggota
            </a>
        @endcan
    </div>

    @include('proyek._tabs', ['aktif' => 'anggota'])

    @if ($anggota->isEmpty())
        <div class="card p-8 text-center text-sm text-ink-3">
            <x-fa name="users" class="mr-1 text-lg text-ink-4" />
            <p class="mb-3">Belum ada anggota tim di proyek ini.</p>
            @can('kelolaProyek', $proyek)
                <a href="{{ route('proyek.anggota.create', $proyek) }}" class="btn btn-primary btn-sm">
                    <x-fa name="user-plus" /> Tambah Anggota Pertama
                </a>
            @endcan
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($anggota as $item)
                <div class="card flex flex-col p-4">
                    <div class="mb-2 flex items-start justify-between gap-2">
                        <a href="{{ route('proyek.anggota.show', [$proyek, $item]) }}"
                           class="flex min-w-0 items-center gap-2 font-semibold hover:text-accent">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent-soft text-sm text-accent">
                                <x-fa name="user" />
                            </span>
                            <span class="truncate">{{ $item->nama }}</span>
                        </a>
                        @if ($item->peran)
                            <span class="shrink-0 rounded-md bg-surface-2 px-2 py-0.5 text-[11px] text-ink-2">{{ $item->peran }}</span>
                        @endif
                    </div>

                    <dl class="mb-3 space-y-1.5 text-xs text-ink-2">
                        <div class="flex items-center gap-2">
                            <dt class="w-20 shrink-0 text-ink-4"><x-fa name="envelope" class="mr-1" />Email</dt>
                            <dd class="truncate">{{ $item->email ?: '-' }}</dd>
                        </div>
                        <div class="flex items-center gap-2">
                            <dt class="w-20 shrink-0 text-ink-4"><x-fa name="phone" class="mr-1" />Telepon</dt>
                            <dd>{{ $item->telepon ?: '-' }}</dd>
                        </div>
                        <div class="flex items-center gap-2">
                            <dt class="w-20 shrink-0 text-ink-4"><x-fa name="money-bill-wave" class="mr-1" />Biaya</dt>
                            <dd>
                                @if ($item->biaya_harian !== null)
                                    Rp {{ number_format((float) $item->biaya_harian, 0, ',', '.') }} / hari
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <div class="mb-4 flex flex-wrap gap-2 text-[11px]">
                        @php $rekap = $rekapAnggota[$item->id] ?? null; @endphp
                        @if ($item->user)
                            <span class="inline-flex items-center gap-1 rounded-md bg-accent-soft px-2 py-1 font-medium text-accent">
                                <x-fa name="user-check" />Akun Terhubung
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1 rounded-md bg-surface-2 px-2 py-1 text-ink-2">
                            <x-fa name="list-check" />{{ $item->tugas_count }} tugas ({{ $rekap['total_hari_kerja'] ?? 0 }} hari)
                        </span>
                        @if (($rekap['total_biaya'] ?? 0) > 0)
                            <span class="inline-flex items-center gap-1 rounded-md bg-surface-2 px-2 py-1 font-medium text-ink-2">
                                <x-fa name="coins" />Rp {{ number_format((float) $rekap['total_biaya'], 0, ',', '.') }}
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1 rounded-md bg-surface-2 px-2 py-1 text-ink-2">
                            <x-fa name="calendar-xmark" />{{ $item->cuti_count }} cuti
                        </span>
                    </div>

                    <div class="mt-auto flex items-center gap-2 border-t border-line pt-3">
                        <a href="{{ route('proyek.anggota.show', [$proyek, $item]) }}" class="btn btn-primary btn-sm">
                            <x-fa name="eye" /> Detail
                        </a>
                        @can('kelolaProyek', $proyek)
                            <a href="{{ route('proyek.anggota.edit', [$proyek, $item]) }}" class="btn btn-secondary btn-sm">
                                <x-fa name="pen" /> Ubah
                            </a>
                            <form method="POST" action="{{ route('proyek.anggota.destroy', [$proyek, $item]) }}"
                                  onsubmit="return confirm('Hapus anggota ini beserta cuti dan penugasannya?')">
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
    @endif
@endsection
