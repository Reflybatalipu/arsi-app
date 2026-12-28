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
     * Semua pengguna login dapat melihat detail proyek.
     */
    public function view(User $user, Proyek $proyek): bool
    {
        return true;
    }

    /**
     * Semua pengguna login dapat membuat proyek sendiri.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Hanya pemilik proyek yang boleh mengubah jadwal dan isinya.
     */
    public function update(User $user, Proyek $proyek): bool
    {
        return $user->id === $proyek->user_id;
    }

    /**
     * Hanya pemilik proyek yang boleh menghapus proyek.
     */
    public function delete(User $user, Proyek $proyek): bool
    {
        return $this->update($user, $proyek);
    }
}
