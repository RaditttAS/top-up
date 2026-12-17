<?php

namespace App\Policies;

use App\Models\Pemesanan;
use App\Models\User;

class PemesananPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function view(User $user, Pemesanan $pemesanan): bool
    {
        return $user->role === 'admin';
    }

    public function create(User $user): bool
    {
        // Data pemesanan hanya dibuat melalui formulir order pelanggan.
        return false;
    }

    public function update(User $user, Pemesanan $pemesanan): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, Pemesanan $pemesanan): bool
    {
        return $user->role === 'admin';
    }
}
