@php
    $dipilih = collect(old('anggota', $anggotaTerpilih ?? []))->map(fn ($v) => (int) $v)->all();
    $warnaTerpilih = old('warna', $tugas->warna ?? \App\Models\TugasProyek::WARNA_BAWAAN);
    $prioritasTerpilih = old('prioritas', isset($tugas) && $tugas->prioritas ? $tugas->prioritas->value : 'sedang');
    $statusTerpilih = old('status', isset($tugas) && $tugas->status ? $tugas->status->value : 'belum');
    $progresTerpilih = old('progres', $tugas->progres ?? 0);
@endphp

<div class="space-y-5">
    <div>
        <label for="nama" class="label"><x-fa name="font" class="text-ink-4" />Nama Tugas</label>
        <input type="text" name="nama" id="nama" value="{{ old('nama', $tugas->nama ?? '') }}" required class="input">
    </div>

    <div>
        <label for="deskripsi" class="label"><x-fa name="align-left" class="text-ink-4" />Deskripsi</label>
        <textarea name="deskripsi" id="deskripsi" rows="3" class="input">{{ old('deskripsi', $tugas->deskripsi ?? '') }}</textarea>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="induk_id" class="label"><x-fa name="layer-group" class="text-ink-4" />Tugas Induk (opsional)</label>
            <select name="induk_id" id="induk_id" class="input cursor-pointer">
                <option value="">— Tugas utama —</option>
                @foreach ($opsiInduk as $opsi)
                    <option value="{{ $opsi['id'] }}" @selected((string) old('induk_id', $tugas->induk_id ?? '') === (string) $opsi['id'])>
                        {{ $opsi['label'] }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-ink-4">
                <x-fa name="circle-info" class="mr-1" />Pilih induk agar tugas menjadi sub-tugas. Durasi tugas induk mengikuti sub-tugasnya.
            </p>
        </div>

        <div>
            <label for="mulai" class="label"><x-fa name="calendar-day" class="text-ink-4" />Tanggal Mulai (opsional)</label>
            <input type="date" name="mulai" id="mulai"
                   value="{{ old('mulai', isset($tugas) && $tugas->mulai ? $tugas->mulai->format('Y-m-d') : '') }}"
                   class="input">
            <p class="mt-1 text-xs text-ink-4">
                <x-fa name="circle-info" class="mr-1" />Batas paling cepat. Kosongkan agar mengikuti predecessor & kalender.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label for="durasi" class="label"><x-fa name="hourglass-half" class="text-ink-4" />Durasi (hari kerja)</label>
            <input type="number" name="durasi" id="durasi" min="1" max="365" required
                   value="{{ old('durasi', $tugas->durasi ?? 1) }}" class="input">
        </div>

        <div>
            <label for="prioritas" class="label"><x-fa name="gauge-high" class="text-ink-4" />Prioritas</label>
            <select name="prioritas" id="prioritas" required class="input cursor-pointer">
                @foreach (\App\Enums\Priority::cases() as $prioritas)
                    <option value="{{ $prioritas->value }}" @selected($prioritasTerpilih === $prioritas->value)>
                        {{ $prioritas->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="status" class="label"><x-fa name="circle-half-stroke" class="text-ink-4" />Status</label>
            <select name="status" id="status" class="input cursor-pointer">
                @foreach (\App\Enums\StatusTugasProyek::cases() as $status)
                    <option value="{{ $status->value }}" @selected($statusTerpilih === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="progres" class="label"><x-fa name="bars-progress" class="text-ink-4" />Progres (%)</label>
            <input type="number" name="progres" id="progres" min="0" max="100"
                   value="{{ $progresTerpilih }}" class="input">
        </div>

        <div>
            <label for="warna" class="label"><x-fa name="palette" class="text-ink-4" />Warna Bar Gantt</label>
            <div class="flex items-center gap-2">
                <input type="color" name="warna" id="warna" value="{{ $warnaTerpilih }}"
                       class="h-10 w-14 cursor-pointer rounded-md border border-stroke bg-surface p-1">
                <span class="text-xs text-ink-3">Warna</span>
            </div>
        </div>
    </div>

    <div>
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <span class="label mb-0"><x-fa name="users" class="text-ink-4" />Alokasi Anggota Tim</span>
            @can('kelolaProyek', $proyek)
                <a href="{{ route('proyek.anggota.create', $proyek) }}" class="chip">
                    <x-fa name="user-plus" /> Tambah Anggota
                </a>
            @endcan
        </div>

        @if ($daftarAnggota->isEmpty())
            <p class="rounded-md border border-dashed border-line px-3 py-3 text-xs text-ink-3">
                <x-fa name="circle-info" class="mr-1 text-ink-4" />Belum ada anggota tim. Tambahkan anggota terlebih dahulu untuk menugaskan tugas.
            </p>
        @else
            <div class="space-y-2 rounded-lg border border-line bg-surface-2/50 p-3">
                @foreach ($daftarAnggota as $anggota)
                    <div class="grid grid-cols-1 items-center gap-2 sm:grid-cols-12">
                        <label class="flex items-center gap-2 text-sm sm:col-span-5">
                            <input type="checkbox" name="anggota[]" value="{{ $anggota->id }}"
                                   @checked(in_array($anggota->id, $dipilih, true))
                                   class="h-4 w-4 accent-[var(--color-accent)]">
                            <span class="font-medium">{{ $anggota->nama }}</span>
                            @if ($anggota->peran)
                                <span class="text-xs text-ink-4">· {{ $anggota->peran }}</span>
                            @endif
                        </label>
                        <div class="sm:col-span-7">
                            <input type="text" name="peran[{{ $anggota->id }}]"
                                   value="{{ old('peran.'.$anggota->id, $peranTerpilih[$anggota->id] ?? '') }}"
                                   placeholder="Peran pada tugas ini (opsional, mis. Programmer)"
                                   class="input py-1.5 text-xs">
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const status = document.getElementById('status');
                const progres = document.getElementById('progres');
                if (!status || !progres) return;

                status.addEventListener('change', function () {
                    if (status.value === 'selesai') progres.value = 100;
                    else if (status.value === 'belum') progres.value = 0;
                    else if (Number(progres.value) >= 100) progres.value = 50;
                });

                progres.addEventListener('input', function () {
                    const nilai = Number(progres.value || 0);
                    if (nilai >= 100) status.value = 'selesai';
                    else if (nilai > 0) status.value = 'dikerjakan';
                    else if (status.value === 'selesai') status.value = 'belum';
                });
            });
        </script>
    @endpush
@endonce
