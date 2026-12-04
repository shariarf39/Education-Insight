<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Activity log is read-only. */
class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_activity_log');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->can('view_activity_log');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }
}
