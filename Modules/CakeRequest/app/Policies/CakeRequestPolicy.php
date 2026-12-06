<?php

namespace Modules\CakeRequest\Policies;

use Modules\CakeRequest\Models\CakeRequest;
use Modules\User\Enums\UserRole;
use Modules\User\Models\User;

/** Admins and sales staff answer cake requests; bakers can read them to plan production. */
class CakeRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CakeRequest $request): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false; // requests come from the public form only
    }

    public function update(User $user, CakeRequest $request): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Staff);
    }

    public function delete(User $user, CakeRequest $request): bool
    {
        return $user->isAdmin();
    }
}
