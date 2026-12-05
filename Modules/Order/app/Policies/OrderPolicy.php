<?php

namespace Modules\Order\Policies;

use Modules\Order\Models\Order;
use Modules\User\Enums\UserRole;
use Modules\User\Models\User;

/** Sales staff and admins handle orders; bakers can read them (to plan batches). */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Order $order): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Staff);
    }

    public function update(User $user, Order $order): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Staff);
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->isAdmin();
    }
}
