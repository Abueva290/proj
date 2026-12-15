<?php

namespace App\Policies;

use App\Models\InventoryRequest;
use App\Models\User;

class InventoryRequestPolicy
{
    public function view(User $user, InventoryRequest $request): bool
    {
        return $user->hasRole(User::ROLE_STAFF, User::ROLE_CONTROLLER)
            || $request->requested_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_SUPERVISOR, User::ROLE_STAFF);
    }

    public function review(User $user, InventoryRequest $request): bool
    {
        return $user->hasRole(User::ROLE_CONTROLLER);
    }
}
