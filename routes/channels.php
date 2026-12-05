<?php

use Illuminate\Support\Facades\Broadcast;
use Modules\User\Models\User;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

// Back-office feed (new orders, cake requests): any logged-in team member. Carries customer names.
Broadcast::channel('back-office', fn ($user) => $user instanceof User);

// The "oven" channel is public: no authorization needed, no personal data.
