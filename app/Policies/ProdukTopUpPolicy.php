<?php

namespace App\Policies;

use App\Models\ProdukTopUp;
use App\Models\User;

class ProdukTopUpPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function view(User $user, ProdukTopUp $produkTopUp): bool
    {
        return $user->role === 'admin';
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, ProdukTopUp $produkTopUp): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, ProdukTopUp $produkTopUp): bool
    {
        return $user->role === 'admin';
    }
}
