@extends('layouts.app')

@section('title', 'PERT Chart — '.$proyek->nama)

@section('content')
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('proyek.show', $proyek) }}" class="text-xs text-ink-3 hover:text-accent">
                <x-fa name="arrow-left" class="mr-1" />{{ $proyek->nama }}
            </a>
            <h1 class="mt-1 flex items-center gap-2 text-xl font-semibold">
                <x-fa name="diagram-project" class="text-accent" />PERT Chart
            </h1>
            <p class="text-sm text-ink-3">
                Diagram jaringan tugas &amp; ketergantungan · {{ $hasil['durasi_hari_kerja'] }} hari kerja
            </p>
        </div>
        <a href="{{ route('proyek.gantt', $proyek) }}" class="btn btn-secondary btn-sm">
            <x-fa name="chart-gantt" /> Gantt Chart
        </a>
    </div>

    @include('proyek._tabs', ['aktif' => 'pert'])

    @if ($hasil['siklik'])
        <div class="mb-4 flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/60 dark:text-red-200">
            <x-fa name="triangle-exclamation" /> Terdapat siklus ketergantungan sehingga diagram jaringan tidak dapat disusun sempurna.
        </div>
    @endif

    @if (empty($diagram['node']))
        <div class="card p-8 text-center text-sm text-ink-3">
            <x-fa name="diagram-project" class="mr-1 text-lg text-ink-4" />
            <p class="mb-3">Belum ada tugas untuk digambarkan dalam PERT Chart.</p>
            @can('update', $proyek)
                <a href="{{ route('proyek.tugas.create', $proyek) }}" class="btn btn-primary btn-sm">
                    <x-fa name="plus" /> Tambah Tugas
                </a>
            @endcan
        </div>
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto p-3">
                <svg width="{{ $diagram['lebar'] }}" height="{{ $diagram['tinggi'] }}"
                     viewBox="0 0 {{ $diagram['lebar'] }} {{ $diagram['tinggi'] }}" role="img"
                     aria-label="Diagram jaringan PERT">
                    <defs>
                        <marker id="panah-pert" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                            <path d="M 0 0 L 10 5 L 0 10 z" fill="currentColor"></path>
                        </marker>
                    </defs>

                    {{-- Panah ketergantungan --}}
                    @foreach ($diagram['tepi'] as $tepi)
                        <path d="{{ $tepi['path'] }}" fill="none" stroke="currentColor" stroke-width="1.5"
                              class="{{ $tepi['tipe']->value === 'FS' ? 'text-ink-4' : 'text-accent' }}"
                              marker-end="url(#panah-pert)"></path>
                    @endforeach

                    {{-- Node tugas --}}
                    @foreach ($diagram['node'] as $node)
                        <a href="{{ route('proyek.tugas.show', [$proyek, $node['id']]) }}">
                            <g>
                                <rect x="{{ $node['x'] }}" y="{{ $node['y'] }}" width="210" height="76" rx="8"
                                      class="fill-surface {{ $node['kritis'] ? 'stroke-red-500' : 'stroke-stroke' }}"
                                      stroke-width="{{ $node['kritis'] ? 2.5 : 1.5 }}"
                                      @if ($node['ringkasan']) stroke-dasharray="5 4" @endif></rect>
                                <rect x="{{ $node['x'] }}" y="{{ $node['y'] }}" width="6" height="76" rx="3"
                                      fill="{{ $node['warna'] }}"></rect>

                                <text x="{{ $node['x'] + 16 }}" y="{{ $node['y'] + 22 }}"
                                      class="fill-ink text-[11px] font-semibold">
                                    {{ $node['wbs'] }} · {{ \Illuminate\Support\Str::limit($node['nama'], 24) }}
                                </text>
                                <text x="{{ $node['x'] + 16 }}" y="{{ $node['y'] + 40 }}" class="fill-ink-3 text-[10px]">
                                    @if ($node['mulai'] && $node['selesai'])
                                        {{ $node['mulai']->isoFormat('D MMM') }} – {{ $node['selesai']->isoFormat('D MMM') }}
                                    @else
                                        -
                                    @endif
                                </text>
                                <text x="{{ $node['x'] + 16 }}" y="{{ $node['y'] + 56 }}" class="fill-ink-4 text-[10px]">
                                    {{ $node['durasi'] }} hari · {{ $node['progres'] ?? 0 }}%{{ $node['ringkasan'] ? ' · ringkasan' : '' }}
                                </text>
                                @if ($node['kritis'])
                                    <text x="{{ $node['x'] + 190 }}" y="{{ $node['y'] + 22 }}" text-anchor="end" class="fill-red-500 text-[10px] font-bold">
                                        KRITIS
                                    </text>
                                @endif
                            </g>
                        </a>
                    @endforeach
                </svg>
            </div>
        </div>

        <div class="card mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 p-3 text-xs text-ink-3">
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-6 rounded-sm border-2 border-red-500 bg-surface"></span> Node jalur kritis
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-6 rounded-sm border border-stroke bg-surface"></span> Node biasa
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-6 rounded-sm border border-dashed border-stroke bg-surface"></span> Tugas induk (ringkasan)
            </span>
            <span class="flex items-center gap-1.5">
                <x-fa name="arrow-right-long" /> Panah abu = FS, biru = SS/FF/SF
            </span>
        </div>
    @endif
@endsection
