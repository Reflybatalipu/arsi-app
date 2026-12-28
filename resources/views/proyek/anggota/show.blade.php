@extends('layouts.app')

@section('title', $anggota->nama.' — Anggota Tim')

@section('content')
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('proyek.anggota.index', $proyek) }}" class="text-xs text-ink-3 hover:text-accent">
                <x-fa name="arrow-left" class="mr-1" />Anggota Tim — {{ $proyek->nama }}
            </a>
            <h1 class="mt-1 flex items-center gap-2 text-xl font-semibold">
                <x-fa name="user" class="text-accent" />{{ $anggota->nama }}
            </h1>
            <p class="text-sm text-ink-3">{{ $anggota->peran ?: 'Anggota tim' }}</p>
        </div>

        @can('kelolaProyek', $proyek)
            <div class="flex gap-2">
                <a href="{{ route('proyek.anggota.edit', [$proyek, $anggota]) }}" class="btn btn-secondary btn-sm">
                    <x-fa name="pen" /> Ubah
                </a>
                <form method="POST" action="{{ route('proyek.anggota.destroy', [$proyek, $anggota]) }}"
                      onsubmit="return confirm('Hapus anggota ini beserta cuti dan penugasannya?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">
                        <x-fa name="trash" /> Hapus
                    </button>
                </form>
            </div>
        @endcan
    </div>

    @include('proyek._tabs', ['aktif' => 'anggota'])

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-1">
            {{-- Data diri --}}
            <section class="card p-5">
                <h2 class="panel-judul mb-3"><x-fa name="id-card" /> Data Anggota</h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex gap-3">
                        <dt class="dt-label"><x-fa name="user-tie" class="text-ink-4" />Peran</dt>
                        <dd>{{ $anggota->peran ?: '-' }}</dd>
                    </div>
                    <div class="flex gap-3">
                        <dt class="dt-label"><x-fa name="user-check" class="text-ink-4" />Akun Kolaborator</dt>
                        <dd>
                            @if ($anggota->user)
                                <span class="inline-flex items-center gap-1 rounded-md bg-accent-soft px-2 py-0.5 text-xs font-medium text-accent">
                                    {{ $anggota->user->name }}
                                </span>
                            @else
                                <span class="text-ink-4">Eksternal (tidak terhubung)</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex gap-3">
                        <dt class="dt-label"><x-fa name="envelope" class="text-ink-4" />Email</dt>
                        <dd class="min-w-0 break-all">{{ $anggota->email ?: '-' }}</dd>
                    </div>
                    <div class="flex gap-3">
                        <dt class="dt-label"><x-fa name="phone" class="text-ink-4" />Telepon</dt>
                        <dd>{{ $anggota->telepon ?: '-' }}</dd>
                    </div>
                    <div class="flex gap-3">
                        <dt class="dt-label"><x-fa name="money-bill-wave" class="text-ink-4" />Biaya / Hari</dt>
                        <dd>
                            @if ($anggota->biaya_harian !== null)
                                Rp {{ number_format((float) $anggota->biaya_harian, 0, ',', '.') }}
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Cuti pribadi --}}
            <section class="card p-5">
                <h2 class="panel-judul mb-3"><x-fa name="calendar-xmark" /> Hari Libur Pribadi / Cuti</h2>

                @if ($anggota->cuti->isEmpty())
                    <p class="mb-3 text-sm text-ink-3">
                        <x-fa name="inbox" class="mr-1 text-ink-4" />Belum ada cuti tercatat.
                    </p>
                @else
                    <ul class="mb-4 space-y-2">
                        @foreach ($anggota->cuti as $cuti)
                            <li class="flex items-start justify-between gap-2 rounded-md border border-line bg-surface-2/60 px-3 py-2 text-sm">
                                <div class="min-w-0">
                                    <p class="flex items-center gap-1.5 font-medium">
                                        <x-fa name="calendar-day" class="text-ink-4" />
                                        {{ $cuti->tanggal_mulai->isoFormat('D MMM Y') }} – {{ $cuti->tanggal_selesai->isoFormat('D MMM Y') }}
                                    </p>
                                    @if ($cuti->keterangan)
                                        <p class="mt-0.5 text-xs text-ink-3">{{ $cuti->keterangan }}</p>
                                    @endif
                                </div>
                                @can('update', $proyek)
                                    <form method="POST" action="{{ route('proyek.cuti.destroy', [$proyek, $anggota, $cuti]) }}"
                                          onsubmit="return confirm('Hapus data cuti ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm" title="Hapus cuti">
                                            <x-fa name="trash" />
                                        </button>
                                    </form>
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                @endif

                @can('update', $proyek)
                    <form method="POST" action="{{ route('proyek.cuti.store', [$proyek, $anggota]) }}" class="space-y-3 border-t border-line pt-4">
                        @csrf
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="tanggal_mulai" class="label"><x-fa name="calendar-day" class="text-ink-4" />Mulai</label>
                                <input type="date" name="tanggal_mulai" id="tanggal_mulai" required
                                       value="{{ old('tanggal_mulai') }}" class="input">
                            </div>
                            <div>
                                <label for="tanggal_selesai" class="label"><x-fa name="calendar-day" class="text-ink-4" />Selesai</label>
                                <input type="date" name="tanggal_selesai" id="tanggal_selesai" required
                                       value="{{ old('tanggal_selesai') }}" class="input">
                            </div>
                        </div>
                        <div>
                            <label for="keterangan" class="label"><x-fa name="align-left" class="text-ink-4" />Keterangan</label>
                            <input type="text" name="keterangan" id="keterangan" value="{{ old('keterangan') }}"
                                   placeholder="mis. Cuti keluarga" class="input">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <x-fa name="plus" /> Tambah Cuti
                        </button>
                    </form>
                @endcan
            </section>
        </div>

        {{-- Tugas yang ditugaskan --}}
        <section class="card p-5 xl:col-span-2">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="panel-judul"><x-fa name="list-check" /> Tugas yang Ditugaskan</h2>
                <a href="{{ route('proyek.sumber-daya', $proyek) }}" class="chip">
                    <x-fa name="chart-column" /> Lihat Resource Chart
                </a>
            </div>

            @if ($anggota->tugas->isEmpty())
                <p class="text-sm text-ink-3">
                    <x-fa name="inbox" class="mr-1 text-ink-4" />Belum ada tugas yang dialokasikan ke anggota ini.
                </p>
            @else
                @php
                    $tarifAnggota = (float) ($anggota->biaya_harian ?? 0);
                    $totalHariTugas = 0;
                    $totalBiayaTugas = 0.0;
                @endphp
                <ul class="space-y-2">
                    @foreach ($anggota->tugas as $tugas)
                        @php
                            $durasiTerhitung = (int) ($hasil['tugas'][$tugas->id]['durasi'] ?? $tugas->durasi);
                            $biayaBaris = round($tarifAnggota * $durasiTerhitung, 2);
                            $totalHariTugas += $durasiTerhitung;
                            $totalBiayaTugas += $biayaBaris;
                        @endphp
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-line bg-surface-2/60 px-3 py-2 text-sm">
                            <a href="{{ route('proyek.tugas.show', [$proyek, $tugas]) }}"
                               class="flex min-w-0 items-center gap-2 font-medium hover:text-accent">
                                <span class="inline-block h-2.5 w-2.5 shrink-0 rounded-full border border-black/10" style="background-color: {{ $tugas->warna }}"></span>
                                <span class="truncate">{{ $tugas->nama }}</span>
                            </a>
                            <span class="flex flex-wrap items-center gap-2 text-xs text-ink-3">
                                @if ($tugas->pivot->peran)
                                    <span class="rounded-md bg-accent-soft px-2 py-0.5 text-accent">{{ $tugas->pivot->peran }}</span>
                                @endif
                                <span><x-fa name="hourglass-half" class="mr-1" />{{ $durasiTerhitung }} hari kerja</span>
                                @if ($biayaBaris > 0)
                                    <span class="font-medium text-ink-2">· Rp {{ number_format($biayaBaris, 0, ',', '.') }}</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-md border border-line bg-surface-2 px-3 py-2 text-xs">
                    <span class="text-ink-3">Total alokasi beban kerja anggota: <strong>{{ $totalHariTugas }} hari kerja</strong></span>
                    @if ($totalBiayaTugas > 0)
                        <span class="font-semibold text-ink">Subtotal biaya: Rp {{ number_format($totalBiayaTugas, 0, ',', '.') }}</span>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection
