@extends('layouts.app')

@section('title', 'Gantt Chart — '.$proyek->nama)

@section('content')
    @php
        $hari = $hasil['hari'];
        $totalHari = count($hari);
        $lebarHari = 34;
        $tinggiBaris = 44;
        $lebarKiri = 260;
        $lebarTimeline = $totalHari * $lebarHari;
        $tanggalAwal = $hari[0]['tanggal'] ?? $proyek->tanggal_mulai->copy()->startOfDay();
        $tanggalAkhir = $hasil['selesai']->copy()->startOfDay();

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

        $posisiBar = [];
        foreach ($hasil['urutan'] as $i => $baris) {
            $id = $baris['id'];
            $jadwal = $hasil['tugas'][$id] ?? null;
            if (! $jadwal) {
                continue;
            }
            $offset = max(0, $selisihHari($tanggalAwal, $jadwal['mulai']));
            $span = max(1, $selisihHari($jadwal['mulai'], $jadwal['selesai']) + 1);
            $posisiBar[$id] = [
                'x' => $offset * $lebarHari,
                'lebar' => max($lebarHari - 4, $span * $lebarHari - 4),
                'y' => $i * $tinggiBaris + intdiv($tinggiBaris, 2),
            ];
        }

        $panah = [];
        foreach ($dependensi as $dep) {
            $p = (int) $dep->pendahulu_id;
            $s = (int) $dep->penerus_id;
            if (! isset($posisiBar[$p], $posisiBar[$s])) {
                continue;
            }
            $bp = $posisiBar[$p];
            $bs = $posisiBar[$s];
            $dariKanan = in_array($dep->tipe, [\App\Enums\TipeKetergantungan::FinishStart, \App\Enums\TipeKetergantungan::FinishFinish], true);
            $keKiri = in_array($dep->tipe, [\App\Enums\TipeKetergantungan::FinishStart, \App\Enums\TipeKetergantungan::StartStart], true);
            $x1 = $dariKanan ? $bp['x'] + $bp['lebar'] + 2 : $bp['x'] + 2;
            $x2 = $keKiri ? $bs['x'] + 2 : $bs['x'] + $bs['lebar'] + 2;
            $y1 = $bp['y'];
            $y2 = $bs['y'];
            $arah = $x2 >= $x1 ? 1 : -1;
            $keluar = $x1 + $arah * 10;
            $masuk = $x2 - $arah * 10;

            $path = $y1 === $y2
                ? sprintf('M %d %d L %d %d', $x1, $y1, $x2, $y2)
                : sprintf('M %d %d L %d %d L %d %d L %d %d', $x1, $y1, $keluar, $y1, $keluar, $y2, $masuk, $y2);

            $panah[] = ['path' => $path];
        }

        $tinggiBody = count($hasil['urutan']) * $tinggiBaris;
        $hariIni = now()->startOfDay();
        $offsetHariIni = null;
        if ($totalHari > 0 && $hariIni->gte($tanggalAwal) && $hariIni->lte($tanggalAkhir)) {
            $offsetHariIni = $selisihHari($tanggalAwal, $hariIni);
        }
    @endphp

    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('proyek.show', $proyek) }}" class="text-xs text-ink-3 hover:text-accent">
                <x-fa name="arrow-left" class="mr-1" />{{ $proyek->nama }}
            </a>
            <h1 class="mt-1 flex items-center gap-2 text-xl font-semibold">
                <x-fa name="chart-gantt" class="text-accent" />Gantt Chart
            </h1>
            <p class="text-sm text-ink-3">
                {{ $tanggalAwal->isoFormat('D MMM Y') }} → {{ $tanggalAkhir->isoFormat('D MMM Y') }}
                · {{ $hasil['durasi_hari_kerja'] }} hari kerja
                · progres {{ $hasil['progres'] ?? 0 }}%
            </p>
        </div>
        <a href="{{ route('proyek.tugas.index', $proyek) }}" class="btn btn-secondary btn-sm">
            <x-fa name="list-check" /> Daftar Tugas
        </a>
    </div>

    @include('proyek._tabs', ['aktif' => 'gantt'])

    @if ($hasil['siklik'])
        <div class="mb-4 flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/60 dark:text-red-200">
            <x-fa name="triangle-exclamation" /> Terdapat siklus ketergantungan/sub-tugas sehingga jadwal tidak dapat dihitung.
        </div>
    @endif

    @if ($hasil['urutan'] === [])
        <div class="card p-8 text-center text-sm text-ink-3">
            <x-fa name="chart-gantt" class="mr-1 text-lg text-ink-4" />
            <p class="mb-3">Belum ada tugas untuk ditampilkan di Gantt Chart.</p>
            @can('update', $proyek)
                <a href="{{ route('proyek.tugas.create', $proyek) }}" class="btn btn-primary btn-sm">
                    <x-fa name="plus" /> Tambah Tugas
                </a>
            @endcan
        </div>
    @else
        <div class="card mb-3 overflow-hidden">
            <div class="overflow-x-auto">
                <div class="min-w-max">
                    {{-- Header timeline --}}
                    <div class="flex border-b border-line bg-surface-2/70">
                        <div class="sticky left-0 z-30 flex shrink-0 items-center gap-2 border-r border-line bg-surface px-4 py-2 text-xs font-semibold uppercase tracking-wide text-ink-3"
                             style="width: {{ $lebarKiri }}px;">
                            <x-fa name="list-check" /> Tugas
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

                    {{-- Body chart --}}
                    <div class="relative" style="min-height: {{ $tinggiBody }}px;">
                        {{-- Latar hari libur/akhir pekan --}}
                        <div class="pointer-events-none absolute top-0 bottom-0 z-0"
                             style="left: {{ $lebarKiri }}px; width: {{ $lebarTimeline }}px;">
                            @foreach ($hari as $i => $h)
                                @if (! $h['kerja'])
                                    <div class="absolute top-0 bottom-0 bg-hover"
                                         style="left: {{ $i * $lebarHari }}px; width: {{ $lebarHari }}px;"
                                         title="{{ $h['libur'] }}"></div>
                                @endif
                            @endforeach
                        </div>

                        @if ($offsetHariIni !== null)
                            <div class="pointer-events-none absolute top-0 bottom-0 z-10 w-px bg-accent"
                                 style="left: {{ $lebarKiri + $offsetHariIni * $lebarHari + intdiv($lebarHari, 2) }}px;"
                                 title="Hari ini"></div>
                        @endif

                        @foreach ($hasil['urutan'] as $baris)
                            @php
                                $item = $daftarTugas[$baris['id']] ?? null;
                                $jadwal = $hasil['tugas'][$baris['id']] ?? null;
                            @endphp
                            @if ($item && $jadwal)
                                <div class="relative z-10 flex border-b border-line" style="height: {{ $tinggiBaris }}px;">
                                    <div class="sticky left-0 z-30 flex shrink-0 items-center overflow-hidden border-r border-line bg-surface px-3"
                                         style="width: {{ $lebarKiri }}px;">
                                        <span class="flex min-w-0 items-center gap-1.5" style="padding-left: {{ $baris['level'] * 14 }}px;">
                                            <span class="shrink-0 text-[11px] font-medium text-ink-4">{{ $baris['wbs'] }}</span>
                                            <a href="{{ route('proyek.tugas.show', [$proyek, $item]) }}"
                                               class="truncate text-xs font-medium hover:underline" title="{{ $item->nama }}">
                                                {{ $item->nama }}
                                            </a>
                                            @if ($jadwal['kritis'])
                                                <x-fa name="bolt" class="shrink-0 text-[11px] text-red-600 dark:text-red-400" title="Jalur kritis" />
                                            @endif
                                        </span>
                                    </div>
                                    <div class="relative shrink-0" style="width: {{ $lebarTimeline }}px;">
                                        @if (isset($posisiBar[$item->id]))
                                            @php
                                                $bar = $posisiBar[$item->id];
                                                $progresGantt = (int) ($jadwal['progres'] ?? 0);
                                                $statusGantt = $jadwal['status'] ?? $item->status;
                                            @endphp
                                            <div class="absolute top-1/2 z-10 flex h-6 -translate-y-1/2 items-center overflow-hidden rounded-md px-2 text-[10px] font-semibold text-white shadow-sm ring-1 {{ $jadwal['kritis'] ? 'ring-2 ring-red-500' : 'ring-black/10' }}"
                                                 style="left: {{ $bar['x'] + 2 }}px; width: {{ $bar['lebar'] }}px; background-color: {{ $item->warna }};"
                                                 title="{{ $item->nama }} · {{ $statusGantt->label() }} ({{ $progresGantt }}%) · {{ $jadwal['mulai']->isoFormat('D MMM Y') }}–{{ $jadwal['selesai']->isoFormat('D MMM Y') }} ({{ $jadwal['durasi'] }} hari kerja)">
                                                @if ($progresGantt > 0)
                                                    <span class="pointer-events-none absolute inset-y-0 left-0 bg-black/25" style="width: {{ $progresGantt }}%;"></span>
                                                @endif
                                                @if ($bar['lebar'] >= 60)
                                                    <span class="relative truncate">{{ $jadwal['durasi'] }}h · {{ $progresGantt }}%</span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach

                        {{-- Panah ketergantungan --}}
                        <svg class="pointer-events-none absolute top-0 z-20 text-ink-4"
                             style="left: {{ $lebarKiri }}px;"
                             width="{{ $lebarTimeline }}" height="{{ $tinggiBody }}"
                             viewBox="0 0 {{ $lebarTimeline }} {{ $tinggiBody }}" aria-hidden="true">
                            <defs>
                                <marker id="panah-gantt" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                                    <path d="M 0 0 L 10 5 L 0 10 z" fill="currentColor"></path>
                                </marker>
                            </defs>
                            @foreach ($panah as $p)
                                <path d="{{ $p['path'] }}" fill="none" stroke="currentColor" stroke-width="1.5"
                                      marker-end="url(#panah-gantt)"></path>
                            @endforeach
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <div class="card flex flex-wrap items-center gap-x-5 gap-y-2 p-3 text-xs text-ink-3">
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-6 rounded-sm bg-accent"></span> Bar tugas
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-6 rounded-sm bg-accent ring-2 ring-red-500"></span> Jalur kritis
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-6 rounded-sm border border-line bg-hover"></span> Akhir pekan / hari libur
            </span>
            <span class="flex items-center gap-1.5">
                <x-fa name="arrow-right-long" /> Panah = ketergantungan (FS/SS/FF/SF)
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-px bg-accent"></span> Hari ini
            </span>
        </div>

        <p class="mt-2 text-xs text-ink-4">
            <x-fa name="circle-info" class="mr-1" />Geser ke kanan untuk melihat timeline lengkap. Tugas induk tampil di atas sub-tugasnya (WBS).
        </p>
    @endif
@endsection
