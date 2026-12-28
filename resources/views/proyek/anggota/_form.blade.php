<div class="space-y-4">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="nama" class="label"><x-fa name="user" class="text-ink-4" />Nama Anggota</label>
            <input type="text" name="nama" id="nama" value="{{ old('nama', $anggota->nama ?? '') }}" required class="input">
        </div>
        <div>
            <label for="peran" class="label"><x-fa name="user-tie" class="text-ink-4" />Peran / Jabatan</label>
            <input type="text" name="peran" id="peran" value="{{ old('peran', $anggota->peran ?? '') }}"
                   placeholder="mis. Project Manager, Programmer, Tester" class="input">
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="email" class="label"><x-fa name="envelope" class="text-ink-4" />Email</label>
            <input type="email" name="email" id="email" value="{{ old('email', $anggota->email ?? '') }}" class="input">
        </div>
        <div>
            <label for="telepon" class="label"><x-fa name="phone" class="text-ink-4" />Nomor Telepon</label>
            <input type="text" name="telepon" id="telepon" value="{{ old('telepon', $anggota->telepon ?? '') }}" class="input">
        </div>
    </div>

    <div>
        <label for="biaya_harian" class="label"><x-fa name="money-bill-wave" class="text-ink-4" />Biaya / Gaji per Hari (Rp)</label>
        <input type="number" name="biaya_harian" id="biaya_harian" min="0" step="1000"
               value="{{ old('biaya_harian', $anggota->biaya_harian ?? '') }}"
               placeholder="mis. 250000" class="input">
        <p class="mt-1 text-xs text-ink-4">
            <x-fa name="circle-info" class="mr-1" />Opsional. Dipakai untuk menghitung perkiraan biaya proyek.
        </p>
    </div>
</div>
