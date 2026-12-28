<div class="space-y-4">
    <div>
        <label for="user_id" class="label"><x-fa name="user-check" class="text-ink-4" />Hubungkan Akun Pengguna (opsional)</label>
        <select name="user_id" id="user_id" class="input cursor-pointer">
            <option value="">— Tanpa akun (anggota eksternal) —</option>
            @foreach ($daftarPengguna ?? [] as $akun)
                <option value="{{ $akun->id }}"
                        data-nama="{{ $akun->name }}"
                        data-email="{{ $akun->email }}"
                        @selected((string) old('user_id', $anggota->user_id ?? '') === (string) $akun->id)>
                    {{ $akun->name }} ({{ $akun->email }}){{ $akun->kelas ? ' · Kelas '.$akun->kelas : '' }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-ink-4">
            <x-fa name="circle-info" class="mr-1" />Anggota yang terhubung ke akun dapat ikut mengelola tugas, ketergantungan, dan progres proyek ini.
        </p>
    </div>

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

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const pilihAkun = document.getElementById('user_id');
                const inputNama = document.getElementById('nama');
                const inputEmail = document.getElementById('email');
                if (!pilihAkun || !inputNama || !inputEmail) return;

                pilihAkun.addEventListener('change', function () {
                    const opsi = pilihAkun.options[pilihAkun.selectedIndex];
                    if (!opsi || !opsi.value) return;
                    if (opsi.dataset.nama) inputNama.value = opsi.dataset.nama;
                    if (opsi.dataset.email) inputEmail.value = opsi.dataset.email;
                });
            });
        </script>
    @endpush
@endonce
