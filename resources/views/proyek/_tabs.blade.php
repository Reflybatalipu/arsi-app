@php
    $daftarTab = [
        ['kunci' => 'ringkasan', 'label' => 'Ringkasan', 'ikon' => 'chart-pie', 'rute' => route('proyek.show', $proyek)],
        ['kunci' => 'tugas', 'label' => 'Tugas', 'ikon' => 'list-check', 'rute' => route('proyek.tugas.index', $proyek)],
        ['kunci' => 'gantt', 'label' => 'Gantt', 'ikon' => 'chart-gantt', 'rute' => route('proyek.gantt', $proyek)],
        ['kunci' => 'pert', 'label' => 'PERT', 'ikon' => 'diagram-project', 'rute' => route('proyek.pert', $proyek)],
        ['kunci' => 'sumber-daya', 'label' => 'Sumber Daya', 'ikon' => 'users-gear', 'rute' => route('proyek.sumber-daya', $proyek)],
        ['kunci' => 'anggota', 'label' => 'Anggota', 'ikon' => 'users', 'rute' => route('proyek.anggota.index', $proyek)],
        ['kunci' => 'kalender', 'label' => 'Kalender', 'ikon' => 'calendar-xmark', 'rute' => route('proyek.kalender.edit', $proyek)],
    ];
@endphp

<div class="mb-6 flex flex-wrap items-center gap-2 border-b border-line pb-3">
    @foreach ($daftarTab as $tab)
        <a href="{{ $tab['rute'] }}" class="chip {{ ($aktif ?? '') === $tab['kunci'] ? 'chip-aktif' : '' }}">
            <x-fa :name="$tab['ikon']" /> {{ $tab['label'] }}
        </a>
    @endforeach
</div>
