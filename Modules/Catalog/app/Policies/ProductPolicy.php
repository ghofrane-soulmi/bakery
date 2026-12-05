<?php

namespace Modules\Catalog\Policies;

use Modules\Catalog\Models\Product;
use Modules\User\Models\User;

/** Catalog: admin manages everything, baker and staff can only read. */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Product $model): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Product $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Product $model): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function reorder(User $user): bool
    {
        return $user->isAdmin();
    }
}
