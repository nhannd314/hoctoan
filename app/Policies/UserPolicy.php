<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Admins cannot delete themselves, so the panel always keeps at least one admin.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->isAdmin() && ! $user->is($model);
    }
}
