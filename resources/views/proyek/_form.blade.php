<div class="space-y-4">
    <div>
        <label for="nama" class="label"><x-fa name="diagram-project" class="text-ink-4" />Nama Proyek</label>
        <input type="text" name="nama" id="nama" value="{{ old('nama', $proyek->nama ?? '') }}" required class="input">
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="organisasi" class="label"><x-fa name="building" class="text-ink-4" />Organisasi / Perusahaan</label>
            <input type="text" name="organisasi" id="organisasi" value="{{ old('organisasi', $proyek->organisasi ?? '') }}" class="input">
        </div>
        <div>
            <label for="kelas" class="label"><x-fa name="users-rectangle" class="text-ink-4" />Kelas / Angkatan</label>
            <input type="text" name="kelas" id="kelas"
                   value="{{ old('kelas', array_key_exists('proyek', get_defined_vars()) ? ($proyek->kelas ?? '') : (auth()->user()->kelas ?? '')) }}"
                   placeholder="Kosongkan untuk lintas kelas" class="input">
        </div>
    </div>

    <div>
        <label for="deskripsi" class="label"><x-fa name="align-left" class="text-ink-4" />Deskripsi</label>
        <textarea name="deskripsi" id="deskripsi" rows="4" class="input">{{ old('deskripsi', $proyek->deskripsi ?? '') }}</textarea>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="tanggal_mulai" class="label"><x-fa name="calendar-day" class="text-ink-4" />Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" id="tanggal_mulai" required
                   value="{{ old('tanggal_mulai', isset($proyek) && $proyek->tanggal_mulai ? $proyek->tanggal_mulai->format('Y-m-d') : '') }}"
                   class="input">
        </div>
        <div>
            <label for="tanggal_selesai" class="label"><x-fa name="flag-checkered" class="text-ink-4" />Tanggal Selesai</label>
            <input type="date" name="tanggal_selesai" id="tanggal_selesai"
                   value="{{ old('tanggal_selesai', isset($proyek) && $proyek->tanggal_selesai ? $proyek->tanggal_selesai->format('Y-m-d') : '') }}"
                   class="input">
            <p class="mt-1 text-xs text-ink-4">
                <x-fa name="circle-info" class="mr-1" />Opsional. Jika proyek sudah punya tugas, tanggal selesai dihitung otomatis dari jadwal.
            </p>
        </div>
    </div>
</div>
