<?php

namespace App\Policies;

use App\Models\Kelas;
use App\Models\Rpp;
use App\Models\User;

// Fitur: PBI-6 Kelola Rancangan Pelaksanaan Pembelajaran (RPP) (NFR-04)
class RppPolicy
{
    /**
     * Guru hanya boleh mengelola RPP di kelas yang diampunya.
     * Guru lain dan Admin ditolak (403).
     */
    public function kelola(User $user, Rpp $rpp): bool
    {
        return $user->peran === 'guru'
            && $rpp->guru_id === $user->id
            && $rpp->kelas?->guru_id === $user->id;
    }

    /** Dipakai untuk memastikan kelas pilihan adalah kelas yang diampu guru. */
    public function pakaiKelas(User $user, Kelas $kelas): bool
    {
        return $user->peran === 'guru' && $kelas->guru_id === $user->id;
    }
}
