@extends('layouts.app')

@section('title', 'Resource Chart — '.$proyek->nama)

@section('content')
    @php
        $hari = $hasil['hari'];
        $totalHari = count($hari);
        $lebarHari = 34;
        $tinggiBaris = 52;
        $lebarKiri = 280;
        $lebarTimeline = $totalHari * $lebarHari;
        $tanggalAwal = $hari[0]['tanggal'] ?? $proyek->tanggal_mulai->copy()->startOfDay();
        $tanggalAkhir = $hasil['selesai']->copy()->startOfDay();
        $tinggiBody = count($analisis['anggota']) * $tinggiBaris;

        $selisihHari = fn ($a, $b) => (int) round(($b->copy()->startOfDay()->timestamp - $a->copy()->startOfDay()->timestamp) / 86400);

        $bulan = [];
        foreach ($hari as $h) {
            $kunci = $h['tanggal']->format('Y-m');
            if ($bulan === [] || $bulan[array_key_last($bulan)]['kunci'] !== $kunci) {
                $bulan[] = ['kunci' => $kunci, 'label' => $h['tanggal']->isoFormat('MMMM Y'), 'jumlah' => 1];
            } else {
                $bulan[array_key_last($bulan)]['jumlah']++;
            }
        }

        $rentangBar = function ($mulai, $selesai) use ($tanggalAwal, $totalHari, $selisihHari, $lebarHari) {
            $offset = max(0, $selisihHari($tanggalAwal, $mulai));
            $akhir = min($totalHari - 1, $selisihHari($tanggalAwal, $selesai));

            if ($akhir < 0 || $offset >= $totalHari) {
                return null;
            }

            $span = max(1, $akhir - $offset + 1);

            return [
                'left' => $offset * $lebarHari + 2,
                'width' => max($lebarHari - 4, $span * $lebarHari - 4),
            ];
        };
    @endphp

    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('proyek.show', $proyek) }}" class="text-xs text-ink-3 hover:text-accent">
                <x-fa name="arrow-left" class="mr-1" />{{ $proyek->nama }}
            </a>
            <h1 class="mt-1 flex items-center gap-2 text-xl font-semibold">
                <x-fa name="users-gear" class="text-accent" />Resource Chart
            </h1>
            <p class="text-sm text-ink-3">
                Beban kerja &amp; anggaran tiap anggota · {{ $hasil['durasi_hari_kerja'] }} hari kerja
                · total estimasi Rp {{ number_format((float) ($analisis['total_biaya'] ?? 0), 0, ',', '.') }}
            </p>
        </div>
        <a href="{{ route('proyek.anggota.index', $proyek) }}" class="btn btn-secondary btn-sm">
            <x-fa name="users" /> Kelola Anggota
        </a>
    </div>

    @include('proyek._tabs', ['aktif' => 'sumber-daya'])

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Total Estimasi Biaya" :value="'Rp '.number_format((float) ($analisis['total_biaya'] ?? 0), 0, ',', '.')" tone="violet" icon="money-bill-wave" />
        <x-stat-card label="Alokasi Hari-Orang" :value="($analisis['total_hari_orang'] ?? 0).' hari kerja'" tone="blue" icon="users-gear" />
        <x-stat-card label="Bentrok Beban Kerja" :value="$analisis['jumlah_bentrok']" :tone="$analisis['jumlah_bentrok'] > 0 ? 'red' : 'green'" icon="triangle-exclamation" />
    </div>

    @if ($analisis['jumlah_bentrok'] > 0)
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
            <p class="mb-1 flex items-center gap-2 font-semibold">
                <x-fa name="triangle-exclamation" /> {{ $analisis['jumlah_bentrok'] }} bentrok beban kerja terdeteksi
            </p>
            <ul class="list-inside list-disc space-y-1 text-xs">
                @foreach ($analisis['bentrok'] as $bentrok)
                    <li>{{ $bentrok['pesan'] }}</li>
                @endforeach
            </ul>
        </div>
    @elseif ($analisis['anggota'] !== [])
        <div class="mb-6 flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200">
            <x-fa name="circle-check" class="text-emerald-600 dark:text-emerald-400" />
            Tidak ada bentrok. Beban kerja anggota tim masih aman.
        </div>
    @endif

    @if ($analisis['anggota'] === [])
        <div class="card p-8 text-center text-sm text-ink-3">
            <x-fa name="users" class="mr-1 text-lg text-ink-4" />
            <p class="mb-3">Belum ada anggota tim untuk ditampilkan di resource chart.</p>
            @can('kelolaProyek', $proyek)
                <a href="{{ route('proyek.anggota.create', $proyek) }}" class="btn btn-primary btn-sm">
                    <x-fa name="user-plus" /> Tambah Anggota
                </a>
            @endcan
        </div>
    @else
        <div class="card mb-3 overflow-hidden">
            <div class="overflow-x-auto">
                <div class="min-w-max">
                    {{-- Header --}}
                    <div class="flex border-b border-line bg-surface-2/70">
                        <div class="sticky left-0 z-30 flex shrink-0 items-center gap-2 border-r border-line bg-surface px-4 py-2 text-xs font-semibold uppercase tracking-wide text-ink-3"
                             style="width: {{ $lebarKiri }}px;">
                            <x-fa name="users" /> Anggota
                        </div>
                        <div class="relative" style="width: {{ $lebarTimeline }}px;">
                            <div class="flex h-7 border-b border-line text-[11px] font-medium text-ink-3">
                                @foreach ($bulan as $b)
                                    <div class="flex shrink-0 items-center justify-center border-r border-line px-1"
                                         style="width: {{ $b['jumlah'] * $lebarHari }}px;">
                                        {{ $b['label'] }}
                                    </div>
                                @endforeach
                            </div>
                            <div class="flex h-9">
                                @foreach ($hari as $h)
                                    <div class="flex shrink-0 flex-col items-center justify-center border-r border-line text-[10px] leading-tight {{ $h['kerja'] ? 'text-ink-2' : 'bg-surface-2 text-ink-4' }}"
                                         style="width: {{ $lebarHari }}px;"
                                         title="{{ $h['tanggal']->isoFormat('dddd, D MMM Y') }}{{ $h['libur'] ? ' · '.$h['libur'] : '' }}">
                                        <span>{{ $h['tanggal']->day }}</span>
                                        <span class="text-[9px] text-ink-4">{{ $h['tanggal']->isoFormat('dd') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Body --}}
                    <div class="relative" style="min-height: {{ $tinggiBody }}px;">
                        <div class="pointer-events-none absolute top-0 bottom-0 z-0"
                             style="left: {{ $lebarKiri }}px; width: {{ $lebarTimeline }}px;">
                            @foreach ($hari as $i => $h)
                                @if (! $h['kerja'])
                                    <div class="absolute top-0 bottom-0 bg-hover"
                                         style="left: {{ $i * $lebarHari }}px; width: {{ $lebarHari }}px;"></div>
                                @endif
                            @endforeach
                        </div>

                        @foreach ($analisis['anggota'] as $baris)
                            @php
                                $anggota = $baris['anggota'];
                                $punyaBentrok = $baris['bentrok'] !== [];
                            @endphp
                            <div class="relative z-10 flex border-b border-line" style="height: {{ $tinggiBaris }}px;">
                                <div class="sticky left-0 z-30 flex shrink-0 flex-col justify-center gap-0.5 overflow-hidden border-r border-line bg-surface px-3"
                                     style="width: {{ $lebarKiri }}px;">
                                    <div class="flex items-center gap-1.5">
                                        <a href="{{ route('proyek.anggota.show', [$proyek, $anggota]) }}"
                                           class="truncate text-xs font-semibold hover:underline">{{ $anggota->nama }}</a>
                                        @if ($punyaBentrok)
                                            <x-fa name="triangle-exclamation" class="shrink-0 text-[11px] text-red-600 dark:text-red-400" title="Ada bentrok" />
                                        @endif
                                    </div>
                                    <div class="truncate text-[10px] text-ink-4">
                                        {{ $anggota->peran ?: 'Anggota' }}
                                        · {{ $baris['total_hari_kerja'] ?? 0 }}h
                                        @if (($baris['total_biaya'] ?? 0) > 0)
                                            · Rp {{ number_format((float) $baris['total_biaya'], 0, ',', '.') }}
                                        @elseif ($anggota->biaya_harian !== null)
                                            · Rp {{ number_format((float) $anggota->biaya_harian, 0, ',', '.') }}/hari
                                        @endif
                                    </div>
                                </div>
                                <div class="relative shrink-0" style="width: {{ $lebarTimeline }}px;">
                                    {{-- Cuti pribadi --}}
                                    @foreach ($baris['cuti'] as $cuti)
                                        @php $bar = $rentangBar($cuti->tanggal_mulai, $cuti->tanggal_selesai); @endphp
                                        @if ($bar)
                                            <div class="absolute top-1.5 z-10 h-3 rounded-sm border border-amber-400 bg-amber-200/80 dark:border-amber-600 dark:bg-amber-700/60"
                                                 style="left: {{ $bar['left'] }}px; width: {{ $bar['width'] }}px;"
                                                 title="Cuti {{ $cuti->tanggal_mulai->isoFormat('D MMM') }}–{{ $cuti->tanggal_selesai->isoFormat('D MMM') }}{{ $cuti->keterangan ? ' · '.$cuti->keterangan : '' }}"></div>
                                        @endif
                                    @endforeach

                                    {{-- Penugasan tugas --}}
                                    @foreach ($baris['penugasan'] as $tugasBaris)
                                        @php
                                            $bar = $rentangBar($tugasBaris['mulai'], $tugasBaris['selesai']);
                                            $tugasModel = $tugasBaris['tugas'];
                                        @endphp
                                        @if ($bar)
                                            <div class="absolute bottom-1.5 z-10 flex h-6 items-center overflow-hidden rounded-md px-1.5 text-[10px] font-semibold text-white shadow-sm ring-1 {{ $tugasBaris['bentrok'] ? 'ring-2 ring-red-500' : 'ring-black/10' }}"
                                                 style="left: {{ $bar['left'] }}px; width: {{ $bar['width'] }}px; background-color: {{ $tugasModel->warna }};"
                                                 title="{{ $tugasModel->nama }} · {{ $tugasBaris['mulai']->isoFormat('D MMM') }}–{{ $tugasBaris['selesai']->isoFormat('D MMM') }}{{ $tugasBaris['peran'] ? ' · '.$tugasBaris['peran'] : '' }}{{ $tugasBaris['bentrok'] ? ' · BENTROK' : '' }}">
                                                @if ($bar['width'] >= 54)
                                                    <span class="truncate">{{ \Illuminate\Support\Str::limit($tugasModel->nama, 16) }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="card flex flex-wrap items-center gap-x-5 gap-y-2 p-3 text-xs text-ink-3">
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-6 rounded-sm bg-accent"></span> Penugasan tugas
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-6 rounded-sm bg-accent ring-2 ring-red-500"></span> Bentrok / beririsan dengan cuti
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-6 rounded-sm border border-amber-400 bg-amber-200/80"></span> Cuti pribadi
            </span>
        </div>
    @endif
@endsection
