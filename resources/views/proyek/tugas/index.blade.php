@extends('layouts.app')

@section('title', 'Tugas Proyek — '.$proyek->nama)

@section('content')
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('proyek.show', $proyek) }}" class="text-xs text-ink-3 hover:text-accent">
                <x-fa name="arrow-left" class="mr-1" />{{ $proyek->nama }}
            </a>
            <h1 class="mt-1 flex items-center gap-2 text-xl font-semibold">
                <x-fa name="list-check" class="text-accent" />Tugas Proyek
            </h1>
            <p class="text-sm text-ink-3">
                Durasi dalam hari kerja · total {{ $hasil['durasi_hari_kerja'] }} hari kerja
                · progres {{ $hasil['progres'] ?? 0 }}%
                · estimasi biaya Rp {{ number_format((float) ($analisis['total_biaya'] ?? 0), 0, ',', '.') }}
                @if (! $hasil['siklik'])
                    · selesai {{ $hasil['selesai']->isoFormat('D MMM Y') }}
                @endif
            </p>
        </div>

        @can('update', $proyek)
            <a href="{{ route('proyek.tugas.create', $proyek) }}" class="btn btn-primary">
                <x-fa name="plus" /> Tambah Tugas
            </a>
        @endcan
    </div>

    @include('proyek._tabs', ['aktif' => 'tugas'])

    @if ($hasil['siklik'])
        <div class="mb-4 flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/60 dark:text-red-200">
            <x-fa name="triangle-exclamation" /> Terdapat siklus ketergantungan/sub-tugas sehingga jadwal tidak dapat dihitung.
        </div>
    @endif

    @if ($daftarTugas->isEmpty())
        <div class="card p-8 text-center text-sm text-ink-3">
            <x-fa name="inbox" class="mr-1 text-lg text-ink-4" />
            <p class="mb-3">Belum ada tugas di proyek ini.</p>
            @can('update', $proyek)
                <a href="{{ route('proyek.tugas.create', $proyek) }}" class="btn btn-primary btn-sm">
                    <x-fa name="plus" /> Tambah Tugas Pertama
                </a>
            @endcan
        </div>
    @else
        <div class="card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-surface-2/70 text-xs uppercase text-ink-3">
                    <tr>
                        <th class="px-4 py-3"><x-fa name="sitemap" class="mr-1 text-ink-4" />WBS / Tugas</th>
                        <th class="px-4 py-3"><x-fa name="calendar-days" class="mr-1 text-ink-4" />Jadwal</th>
                        <th class="px-4 py-3"><x-fa name="bars-progress" class="mr-1 text-ink-4" />Progres</th>
                        <th class="px-4 py-3"><x-fa name="gauge-high" class="mr-1 text-ink-4" />Prioritas</th>
                        <th class="px-4 py-3"><x-fa name="users" class="mr-1 text-ink-4" />Anggota &amp; Biaya</th>
                        <th class="px-4 py-3"><x-fa name="link" class="mr-1 text-ink-4" />Predecessor</th>
                        @can('update', $proyek)
                            <th class="px-4 py-3 text-right"><x-fa name="gears" class="mr-1 text-ink-4" />Aksi</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($hasil['urutan'] as $baris)
                        @php
                            $item = $daftarTugas[$baris['id']] ?? null;
                            $jadwal = $hasil['tugas'][$baris['id']] ?? null;
                        @endphp
                        @if ($item && $jadwal)
                            <tr class="transition hover:bg-surface-2">
                                <td class="px-4 py-3">
                                    <div class="flex items-start gap-2" style="padding-left: {{ $baris['level'] * 18 }}px">
                                        <span class="mt-0.5 shrink-0 rounded bg-surface-2 px-1.5 py-0.5 text-[11px] font-semibold text-ink-3">{{ $baris['wbs'] }}</span>
                                        <div class="min-w-0">
                                            <a href="{{ route('proyek.tugas.show', [$proyek, $item]) }}"
                                               class="font-medium text-accent hover:underline">
                                                @if ($jadwal['ringkasan'])
                                                    <x-fa name="layer-group" class="mr-1 text-ink-4" />
                                                @endif
                                                {{ $item->nama }}
                                            </a>
                                            <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                                <span class="inline-block h-2.5 w-2.5 rounded-full border border-black/10" style="background-color: {{ $item->warna }}"></span>
                                                @if ($jadwal['kritis'])
                                                    <span class="inline-flex items-center gap-1 rounded-md bg-red-100 px-1.5 py-0.5 text-[10px] font-semibold text-red-700 dark:bg-red-900/60 dark:text-red-300">
                                                        <x-fa name="bolt" />Kritis
                                                    </span>
                                                @endif
                                                @if ($jadwal['ringkasan'])
                                                    <span class="rounded-md bg-accent-soft px-1.5 py-0.5 text-[10px] font-medium text-accent">Ringkasan sub-tugas</span>
                                                @endif
                                                @if ($jadwal['float'] > 0)
                                                    <span class="text-[10px] text-ink-4">Float {{ $jadwal['float'] }} hari</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-ink-2">
                                    <x-fa name="calendar-day" class="mr-1 text-ink-4" />
                                    {{ $jadwal['mulai']->isoFormat('D MMM Y') }} – {{ $jadwal['selesai']->isoFormat('D MMM Y') }}
                                    <div class="mt-0.5 text-xs text-ink-4">
                                        <x-fa name="hourglass-half" class="mr-1" />{{ $jadwal['durasi'] }} hari kerja
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @php
                                        $statusItem = $jadwal['status'] ?? $item->status;
                                        $progresItem = (int) ($jadwal['progres'] ?? $item->progres ?? 0);
                                        $warnaStatus = match ($statusItem->value) {
                                            'selesai' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300',
                                            'dikerjakan' => 'bg-accent-soft text-accent',
                                            default => 'bg-surface-2 text-ink-3',
                                        };
                                    @endphp
                                    <div class="w-32 space-y-1">
                                        <div class="flex items-center justify-between gap-1 text-[11px]">
                                            <span class="rounded px-1.5 py-0.5 font-medium {{ $warnaStatus }}">{{ $statusItem->label() }}</span>
                                            <span class="font-semibold text-ink-2">{{ $progresItem }}%</span>
                                        </div>
                                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-2">
                                            <div class="h-full rounded-full {{ $progresItem >= 100 ? 'bg-emerald-600' : 'bg-accent' }}"
                                                 style="width: {{ $progresItem }}%;"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <x-priority-badge :priority="$item->prioritas" />
                                </td>
                                <td class="px-4 py-3 text-ink-2">
                                    @php $biayaItem = (float) ($analisis['biaya_tugas'][$item->id] ?? 0); @endphp
                                    @if ($item->anggota->isEmpty())
                                        <span class="text-ink-4">-</span>
                                    @else
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($item->anggota as $anggota)
                                                <span class="inline-flex items-center gap-1 rounded-md bg-surface-2 px-1.5 py-0.5 text-xs" title="{{ $anggota->pivot->peran ?: $anggota->peran }}">
                                                    <x-fa name="{{ $anggota->user_id ? 'user-check' : 'user' }}" class="{{ $anggota->user_id ? 'text-accent' : 'text-ink-4' }}" />{{ $anggota->nama }}
                                                </span>
                                            @endforeach
                                        </div>
                                        @if ($biayaItem > 0)
                                            <div class="mt-1 text-xs font-medium text-ink-3">
                                                <x-fa name="money-bill-wave" class="mr-1 text-ink-4" />Rp {{ number_format($biayaItem, 0, ',', '.') }}
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-ink-2">
                                    @php $masuk = $ketergantunganMasuk->get($item->id); @endphp
                                    @if (! $masuk || $masuk->isEmpty())
                                        <span class="text-ink-4">-</span>
                                    @else
                                        <ul class="space-y-0.5">
                                            @foreach ($masuk as $dep)
                                                <li>
                                                    {{ $dep->pendahulu?->nama ?? '-' }}
                                                    <span class="text-ink-4">({{ $dep->tipe->value }}{{ $dep->jeda !== 0 ? ($dep->jeda > 0 ? '+'.$dep->jeda : $dep->jeda) : '' }})</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                                @can('update', $proyek)
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a href="{{ route('proyek.tugas.edit', [$proyek, $item]) }}" class="btn btn-secondary btn-sm" title="Ubah">
                                                <x-fa name="pen" />
                                            </a>
                                            <form method="POST" action="{{ route('proyek.tugas.destroy', [$proyek, $item]) }}"
                                                  onsubmit="return confirm('Hapus tugas ini beserta sub-tugas dan ketergantungannya?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                    <x-fa name="trash" />
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endcan
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
