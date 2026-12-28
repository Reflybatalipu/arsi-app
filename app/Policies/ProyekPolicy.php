<?php

namespace App\Policies;

use App\Models\Proyek;
use App\Models\User;

class ProyekPolicy
{
    /**
     * Semua pengguna login dapat melihat daftar proyek.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Pengguna login dapat melihat detail proyek sesuai lingkup kelas/kolaborasi.
     */
    public function view(User $user, Proyek $proyek): bool
    {
        return $proyek->bisaDilihatOleh($user);
    }

    /**
     * Semua pengguna login dapat membuat proyek sendiri.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Pemilik proyek dan anggota kolaborator terdaftar dapat mengelola jadwal & tugas.
     */
    public function update(User $user, Proyek $proyek): bool
    {
        return $user->id === $proyek->user_id || $proyek->adalahAnggota($user);
    }

    /**
     * Hanya pemilik proyek yang boleh mengubah identitas proyek dan susunan anggota tim.
     */
    public function kelolaProyek(User $user, Proyek $proyek): bool
    {
        return $user->id === $proyek->user_id;
    }

    /**
     * Hanya pemilik proyek yang boleh menghapus proyek.
     */
    public function delete(User $user, Proyek $proyek): bool
    {
        return $user->id === $proyek->user_id;
    }
}
