@extends('layouts.app')

@section('title', 'Kalender Kerja — '.$proyek->nama)

@section('content')
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('proyek.show', $proyek) }}" class="text-xs text-ink-3 hover:text-accent">
                <x-fa name="arrow-left" class="mr-1" />{{ $proyek->nama }}
            </a>
            <h1 class="mt-1 flex items-center gap-2 text-xl font-semibold">
                <x-fa name="calendar-xmark" class="text-accent" />Kalender Kerja
            </h1>
            <p class="text-sm text-ink-3">
                Durasi tugas dihitung dalam hari kerja — akhir pekan dan hari libur tidak dihitung.
            </p>
        </div>
    </div>

    @include('proyek._tabs', ['aktif' => 'kalender'])

    @php
        $namaHari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $hariAktif = $proyek->hariKerja();
    @endphp

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Hari kerja mingguan --}}
        <section class="card p-5">
            <h2 class="panel-judul mb-3"><x-fa name="calendar-week" /> Hari Kerja Mingguan</h2>
            <p class="mb-4 text-xs text-ink-3">
                <x-fa name="circle-info" class="mr-1" />Contoh: centang Senin–Jumat lalu kosongkan Sabtu–Minggu untuk libur akhir pekan.
            </p>

            <form method="POST" action="{{ route('proyek.kalender.update', $proyek) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($namaHari as $nomor => $nama)
                        @php
                            $dipilih = in_array($nomor, array_map('intval', old('hari_kerja', $hariAktif)), true);
                        @endphp
                        <label class="flex cursor-pointer items-center gap-2 rounded-md border border-line bg-surface-2/60 px-3 py-2 text-sm transition hover:bg-hover {{ $dipilih ? 'border-accent' : '' }}">
                            <input type="checkbox" name="hari_kerja[]" value="{{ $nomor }}" @checked($dipilih)
                                   class="h-4 w-4 accent-[var(--color-accent)]" @disabled(! auth()->user()->can('update', $proyek))>
                            <span>{{ $nama }}</span>
                        </label>
                    @endforeach
                </div>

                @can('update', $proyek)
                    <button type="submit" class="btn btn-primary">
                        <x-fa name="floppy-disk" /> Simpan Hari Kerja
                    </button>
                @else
                    <p class="text-xs text-ink-4"><x-fa name="lock" class="mr-1" />Hanya pemilik proyek yang dapat mengubah kalender.</p>
                @endcan
            </form>
        </section>

        {{-- Hari libur khusus --}}
        <section class="card p-5">
            <h2 class="panel-judul mb-3"><x-fa name="umbrella-beach" /> Hari Libur Khusus / Nasional</h2>
            <p class="mb-4 text-xs text-ink-3">
                <x-fa name="circle-info" class="mr-1" />Pilih <strong>berulang tiap tahun</strong> untuk libur nasional (mis. 17 Agustus), atau sekali saja untuk libur khusus.
            </p>

            @if ($hariLibur->isEmpty())
                <p class="mb-4 text-sm text-ink-3">
                    <x-fa name="inbox" class="mr-1 text-ink-4" />Belum ada hari libur tambahan.
                </p>
            @else
                <ul class="mb-4 space-y-2">
                    @foreach ($hariLibur as $libur)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-line bg-surface-2/60 px-3 py-2 text-sm">
                            <div class="min-w-0">
                                <p class="flex items-center gap-1.5 font-medium">
                                    <x-fa name="calendar-day" class="text-ink-4" />{{ $libur->nama }}
                                </p>
                                <p class="mt-0.5 text-xs text-ink-3">
                                    {{ $libur->tanggal->isoFormat('D MMMM Y') }}
                                    <span class="mx-1">·</span>
                                    @if ($libur->berulang)
                                        <span class="inline-flex items-center gap-1 rounded-md bg-accent-soft px-1.5 py-0.5 text-[10px] font-medium text-accent">
                                            <x-fa name="rotate" />Berulang tiap tahun
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-md bg-surface px-1.5 py-0.5 text-[10px] text-ink-3">
                                            <x-fa name="calendar-day" />Sekali saja
                                        </span>
                                    @endif
                                </p>
                            </div>
                            @can('update', $proyek)
                                <form method="POST" action="{{ route('proyek.hari-libur.destroy', [$proyek, $libur]) }}"
                                      onsubmit="return confirm('Hapus hari libur ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" title="Hapus hari libur">
                                        <x-fa name="trash" />
                                    </button>
                                </form>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif

            @can('update', $proyek)
                <form method="POST" action="{{ route('proyek.hari-libur.store', $proyek) }}" class="space-y-3 border-t border-line pt-4">
                    @csrf
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="nama" class="label"><x-fa name="tag" class="text-ink-4" />Nama Hari Libur</label>
                            <input type="text" name="nama" id="nama" required value="{{ old('nama') }}"
                                   placeholder="mis. Hari Kemerdekaan" class="input">
                        </div>
                        <div>
                            <label for="tanggal" class="label"><x-fa name="calendar-day" class="text-ink-4" />Tanggal</label>
                            <input type="date" name="tanggal" id="tanggal" required value="{{ old('tanggal') }}" class="input">
                        </div>
                    </div>
                    <label class="flex cursor-pointer items-center gap-2 text-sm">
                        <input type="checkbox" name="berulang" value="1" @checked(old('berulang'))
                               class="h-4 w-4 accent-[var(--color-accent)]">
                        <span>Berulang setiap tahun (libur nasional)</span>
                    </label>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <x-fa name="plus" /> Tambah Hari Libur
                    </button>
                </form>
            @endcan
        </section>
    </div>

    <p class="mt-4 text-xs text-ink-4">
        <x-fa name="rotate" class="mr-1" />Setiap perubahan kalender otomatis menghitung ulang tanggal semua tugas, jalur kritis, dan tanggal selesai proyek.
    </p>
@endsection
