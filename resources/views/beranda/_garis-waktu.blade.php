{{-- Diagram batang ala Gantt di beranda: tugas proyek, tugas kuliah, dan agenda dalam satu timeline. --}}
<section class="card mb-8 overflow-hidden" id="garis-waktu">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line px-4 py-3 sm:px-5">
        <div>
            <h2 class="panel-judul">
                <x-fa name="chart-gantt" class="text-accent" /> Garis Waktu Tugas &amp; Agenda
            </h2>
            <p class="mt-0.5 text-xs text-ink-4">
                <x-fa name="circle-info" class="mr-1" />Diagram batang ala Gantt: bar = tugas proyek, penanda ◆ = tugas kuliah &amp; agenda.
                @if ($garisWaktu['mulai'] && $garisWaktu['selesai'])
                    <span class="mx-1">·</span>{{ $garisWaktu['mulai']->isoFormat('D MMM Y') }} → {{ $garisWaktu['selesai']->isoFormat('D MMM Y') }}
                @endif
            </p>
        </div>

        @if ($garisWaktu['baris'] !== [])
            <div class="flex flex-wrap items-center gap-1.5" id="tl-filter" role="group" aria-label="Filter garis waktu">
                <button type="button" class="tl-chip chip chip-aktif" data-tl-value="semua" aria-pressed="true">
                    <x-fa name="layer-group" /> Semua
                    <span class="text-[10px] opacity-70">{{ $garisWaktu['jumlah']['total'] }}</span>
                </button>
                @foreach ([
                    'proyek' => ['Proyek', 'diagram-project'],
                    'tugas' => ['Tugas', 'list-check'],
                    'agenda' => ['Agenda', 'calendar-days'],
                ] as $jenis => [$label, $ikon])
                    <button type="button" class="tl-chip chip" data-tl-value="{{ $jenis }}" aria-pressed="false">
                        <x-fa :name="$ikon" /> {{ $label }}
                        <span class="text-[10px] opacity-70">{{ $garisWaktu['jumlah'][$jenis] }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    @if ($garisWaktu['baris'] === [])
        <div class="p-6 text-center text-sm text-ink-3">
            <x-fa name="chart-gantt" class="mr-1 text-lg text-ink-4" />
            Belum ada jadwal untuk ditampilkan. Tambahkan tugas proyek, tugas kuliah, atau agenda agar muncul di diagram.
        </div>
    @else
        @php
            $hari = $garisWaktu['hari'];
            $totalHari = count($hari);
            $lebarHari = 30;
            $tinggiBaris = 44;
            $lebarKiri = 250;
            $lebarTimeline = $totalHari * $lebarHari;
            $tanggalAwal = $hari[0]['tanggal'];
            $tanggalAkhirTimeline = $hari[$totalHari - 1]['tanggal'];

            $bulan = [];
            foreach ($hari as $h) {
                $kunci = $h['tanggal']->format('Y-m');
                if ($bulan === [] || $bulan[array_key_last($bulan)]['kunci'] !== $kunci) {
                    $bulan[] = ['kunci' => $kunci, 'label' => $h['tanggal']->isoFormat('MMMM Y'), 'jumlah' => 1];
                } else {
                    $bulan[array_key_last($bulan)]['jumlah']++;
                }
            }

            $hariIni = now()->startOfDay();
            $offsetHariIni = null;
            if ($hariIni->gte($tanggalAwal) && $hariIni->lte($tanggalAkhirTimeline)) {
                $offsetHariIni = (int) round(($hariIni->timestamp - $tanggalAwal->timestamp) / 86400);
            }
        @endphp

        <div class="overflow-x-auto">
            <div class="min-w-max">
                {{-- Header timeline --}}
                <div class="flex border-b border-line bg-surface-2/70">
                    <div class="sticky left-0 z-30 flex shrink-0 items-center gap-2 border-r border-line bg-surface px-4 py-2 text-xs font-semibold uppercase tracking-wide text-ink-3"
                         style="width: {{ $lebarKiri }}px;">
                        <x-fa name="list-check" /> Item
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
                                <div class="flex shrink-0 flex-col items-center justify-center border-r border-line text-[10px] leading-tight {{ $h['kerja'] ? 'text-ink-2' : 'bg-hover text-ink-4' }}"
                                     style="width: {{ $lebarHari }}px;"
                                     title="{{ $h['tanggal']->isoFormat('dddd, D MMM Y') }}">
                                    <span>{{ $h['tanggal']->day }}</span>
                                    <span class="text-[9px] text-ink-4">{{ $h['tanggal']->isoFormat('dd') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Body chart --}}
                <div class="relative">
                    {{-- Arsir akhir pekan --}}
                    <div class="pointer-events-none absolute top-0 bottom-0 z-0"
                         style="left: {{ $lebarKiri }}px; width: {{ $lebarTimeline }}px;">
                        @foreach ($hari as $i => $h)
                            @if (! $h['kerja'])
                                <div class="absolute top-0 bottom-0 bg-hover"
                                     style="left: {{ $i * $lebarHari }}px; width: {{ $lebarHari }}px;"
                                     title="Akhir pekan"></div>
                            @endif
                        @endforeach
                    </div>

                    {{-- Garis hari ini --}}
                    @if ($offsetHariIni !== null)
                        <div class="pointer-events-none absolute top-0 bottom-0 z-20 w-px bg-accent"
                             style="left: {{ $lebarKiri + $offsetHariIni * $lebarHari + intdiv($lebarHari, 2) }}px;"
                             title="Hari ini"></div>
                    @endif

                    @foreach ($garisWaktu['baris'] as $baris)
                        <div class="tl-baris relative z-10 flex border-b border-line last:border-b-0"
                             data-tl-jenis="{{ $baris['jenis'] }}"
                             style="height: {{ $tinggiBaris }}px;">
                            <div class="sticky left-0 z-30 flex shrink-0 items-center gap-2 overflow-hidden border-r border-line bg-surface px-3"
                                 style="width: {{ $lebarKiri }}px;">
                                <span class="h-7 w-1 shrink-0 rounded-full" style="background-color: {{ $baris['warna'] }};"></span>
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-surface-2 text-[11px] text-ink-3">
                                    <x-fa :name="$baris['ikon']" />
                                </span>
                                <span class="min-w-0">
                                    <a href="{{ $baris['url'] }}"
                                       class="block truncate text-xs font-medium text-ink hover:text-accent"
                                       title="{{ $baris['judul'] }}">{{ $baris['judul'] }}</a>
                                    <span class="block truncate text-[10px] text-ink-4" title="{{ $baris['konteks'] }}">{{ $baris['konteks'] }}</span>
                                </span>
                            </div>

                            <div class="relative shrink-0" style="width: {{ $lebarTimeline }}px;">
                                @if ($baris['milestone'])
                                    <a href="{{ $baris['url'] }}"
                                       class="absolute top-1/2 z-10 h-3 w-3 -translate-x-1/2 -translate-y-1/2 rotate-45 rounded-[2px] shadow-sm ring-2 ring-surface {{ $baris['status'] === 'selesai' ? 'opacity-60' : '' }}"
                                       style="left: {{ $baris['offset'] * $lebarHari + intdiv($lebarHari, 2) }}px; background-color: {{ $baris['warna'] }};"
                                       title="{{ $baris['judul'] }} · {{ $baris['status_label'] }} · {{ $baris['mulai']->isoFormat('D MMM Y') }}"></a>
                                @else
                                    @php
                                        $lebarBar = max($lebarHari - 4, $baris['span'] * $lebarHari - 4);
                                        $progresBar = (int) ($baris['progres'] ?? 0);
                                    @endphp
                                    <a href="{{ $baris['url'] }}"
                                       class="absolute top-1/2 z-10 flex h-6 -translate-y-1/2 items-center overflow-hidden rounded-md px-2 text-[10px] font-semibold text-white shadow-sm ring-1 {{ $baris['kritis'] ? 'ring-2 ring-red-500' : 'ring-black/10' }}"
                                       style="left: {{ $baris['offset'] * $lebarHari + 2 }}px; width: {{ $lebarBar }}px; background-color: {{ $baris['warna'] }};"
                                       title="{{ $baris['judul'] }} · {{ $baris['konteks'] }} · {{ $baris['status_label'] }} · {{ $baris['mulai']->isoFormat('D MMM Y') }}–{{ $baris['selesai']->isoFormat('D MMM Y') }} ({{ $baris['span'] }} hari){{ $baris['kritis'] ? ' · Jalur kritis' : '' }}">
                                        @if ($progresBar > 0 && $progresBar < 100)
                                            <span class="pointer-events-none absolute inset-y-0 left-0 bg-black/20" style="width: {{ $progresBar }}%;"></span>
                                        @endif
                                        @if ($lebarBar >= 56)
                                            <span class="relative truncate">{{ $baris['span'] }}h{{ $progresBar > 0 ? ' · '.$progresBar.'%' : '' }}</span>
                                        @endif
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div id="tl-kosong" class="hidden p-6 text-center text-sm text-ink-3">
            <x-fa name="inbox" class="mr-1 text-ink-4" />Tidak ada item pada filter garis waktu ini.
        </div>

        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-line px-4 py-3 text-[11px] text-ink-3 sm:px-5">
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-6 rounded-sm bg-accent"></span> Tugas proyek (rentang jadwal)
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-2.5 w-2.5 rotate-45 rounded-[2px] bg-accent"></span> Tenggat tugas kuliah
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-2.5 w-2.5 rotate-45 rounded-[2px] bg-violet-500"></span> Agenda pribadi
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-2.5 w-2.5 rotate-45 rounded-[2px] bg-emerald-600"></span> Tugas selesai
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-2.5 w-2.5 rotate-45 rounded-[2px] bg-red-600"></span> Tenggat lewat
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-px bg-accent"></span> Hari ini
            </span>
            <span class="flex items-center gap-1.5">
                <span class="inline-block h-3 w-6 border border-line bg-hover"></span> Akhir pekan
            </span>
            <span class="ml-auto"><x-fa name="circle-info" class="mr-1" />Geser ke kanan untuk melihat timeline lebih jauh.</span>
        </div>
    @endif
</section>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const chips = Array.from(document.querySelectorAll('.tl-chip'));
            const baris = Array.from(document.querySelectorAll('[data-tl-jenis]'));
            const kosong = document.getElementById('tl-kosong');

            if (chips.length === 0) return;

            chips.forEach(function (chip) {
                chip.addEventListener('click', function () {
                    const nilai = chip.dataset.tlValue;

                    chips.forEach(function (c) {
                        const aktif = c === chip;
                        c.classList.toggle('chip-aktif', aktif);
                        c.setAttribute('aria-pressed', aktif ? 'true' : 'false');
                    });

                    let tampil = 0;
                    baris.forEach(function (row) {
                        const terlihat = nilai === 'semua' || row.dataset.tlJenis === nilai;
                        row.classList.toggle('hidden', !terlihat);
                        if (terlihat) tampil++;
                    });

                    if (kosong) kosong.classList.toggle('hidden', tampil > 0);
                });
            });
        });
    </script>
@endpush
