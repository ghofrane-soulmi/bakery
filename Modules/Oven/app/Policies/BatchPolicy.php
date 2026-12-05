<?php

namespace Modules\Oven\Policies;

use Modules\Oven\Models\Batch;
use Modules\User\Enums\UserRole;
use Modules\User\Models\User;

/** Batches: admin and baker manage everything, staff can only read. */
class BatchPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Batch $batch): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    public function update(User $user, Batch $batch): bool
    {
        return $this->manages($user);
    }

    public function delete(User $user, Batch $batch): bool
    {
        return $this->manages($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->manages($user);
    }

    /** Lancer la cuisson, marquer prête, +/−, épuisé. */
    public function operate(User $user, ?Batch $batch = null): bool
    {
        return $this->manages($user);
    }

    private function manages(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Baker);
    }
}
