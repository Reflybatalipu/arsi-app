{{-- Ringkasan proyek milik pengguna di beranda. --}}
<section class="mb-8" id="proyek-saya">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="panel-judul">
            <x-fa name="diagram-project" /> Proyek Saya
        </h2>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('proyek.index') }}" class="chip">
                <x-fa name="folder-open" /> Semua Proyek
            </a>
            <a href="{{ route('proyek.create') }}" class="btn btn-primary btn-sm">
                <x-fa name="plus" /> Proyek Baru
            </a>
        </div>
    </div>

    @if (empty($garisWaktu['proyek']))
        <div class="card border-dashed p-6 text-center text-sm text-ink-3">
            <x-fa name="folder-open" class="mr-1 text-ink-4" />Belum ada proyek. Buat proyek untuk menjadwalkan tugas dalam Gantt.
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($garisWaktu['proyek'] as $ringkasan)
                @php $proyek = $ringkasan['proyek']; @endphp
                <article class="card flex flex-col p-4 transition hover:bg-surface-2">
                    <div class="mb-1 flex items-start justify-between gap-2">
                        <a href="{{ route('proyek.show', $proyek) }}"
                           class="flex min-w-0 items-center gap-2 font-semibold text-ink hover:text-accent">
                            <x-fa name="folder-open" class="shrink-0 text-accent" />
                            <span class="truncate">{{ $proyek->nama }}</span>
                        </a>
                        <div class="flex shrink-0 items-center gap-1">
                            @if (! empty($ringkasan['kolaborator']))
                                <span class="rounded-md bg-accent-soft px-2 py-0.5 text-[10px] font-medium text-accent">
                                    Kolaborator
                                </span>
                            @endif
                            @if ($ringkasan['siklik'])
                                <span class="inline-flex items-center gap-1 rounded-md bg-red-500/10 px-2 py-0.5 text-[10px] font-medium text-red-600 dark:text-red-300">
                                    <x-fa name="triangle-exclamation" /> Siklus
                                </span>
                            @endif
                        </div>
                    </div>

                    <p class="mb-3 text-xs text-ink-3">
                        <x-fa name="building" class="mr-1" />{{ $proyek->organisasi ?: 'Tanpa organisasi' }}
                        @if ($proyek->kelas)
                            <span class="mx-1">·</span><x-fa name="users-rectangle" class="mr-1" />{{ $proyek->kelas }}
                        @endif
                    </p>

                    <div class="mb-3">
                        <div class="mb-1 flex items-center justify-between text-[11px] text-ink-3">
                            <span>Progres</span>
                            <span class="font-semibold text-ink-2">{{ $ringkasan['progres'] ?? 0 }}%</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-2">
                            <div class="h-full rounded-full {{ ($ringkasan['progres'] ?? 0) >= 100 ? 'bg-emerald-600' : 'bg-accent' }}"
                                 style="width: {{ $ringkasan['progres'] ?? 0 }}%;"></div>
                        </div>
                    </div>

                    <dl class="mb-3 grid grid-cols-2 gap-2 text-[11px] text-ink-2">
                        <div class="rounded-md bg-surface-2 px-2 py-1.5">
                            <dt class="text-ink-4"><x-fa name="flag-checkered" class="mr-1" />Selesai</dt>
                            <dd class="font-medium">{{ $ringkasan['selesai'] ? $ringkasan['selesai']->isoFormat('D MMM Y') : '-' }}</dd>
                        </div>
                        <div class="rounded-md bg-surface-2 px-2 py-1.5">
                            <dt class="text-ink-4"><x-fa name="clock" class="mr-1" />Durasi</dt>
                            <dd class="font-medium">{{ $ringkasan['durasi'] }} hari kerja</dd>
                        </div>
                    </dl>

                    <div class="mb-3 flex flex-wrap gap-1.5 text-[11px]">
                        <span class="inline-flex items-center gap-1 rounded-md bg-surface-2 px-2 py-1 text-ink-2">
                            <x-fa name="list-check" />{{ $ringkasan['jumlah_tugas'] }} tugas
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-md bg-surface-2 px-2 py-1 text-ink-2">
                            <x-fa name="users" />{{ $ringkasan['jumlah_anggota'] }} anggota
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-md bg-red-500/10 px-2 py-1 text-red-600 dark:text-red-300">
                            <x-fa name="bolt" />{{ $ringkasan['jumlah_kritis'] }} kritis
                        </span>
                    </div>

                    <div class="mt-auto flex items-center gap-2 border-t border-line pt-3">
                        <a href="{{ route('proyek.show', $proyek) }}" class="btn btn-primary btn-sm">
                            <x-fa name="arrow-right-to-bracket" /> Buka
                        </a>
                        <a href="{{ route('proyek.gantt', $proyek) }}" class="btn btn-secondary btn-sm">
                            <x-fa name="chart-gantt" /> Gantt
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
