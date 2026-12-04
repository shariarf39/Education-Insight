<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Generic permission-based policy: "{ability}_{resource}".
 * Subclasses set $resource (e.g. "category").
 */
abstract class ResourcePolicy
{
    protected string $resource;

    public function viewAny(User $user): bool
    {
        return $user->can("view_any_{$this->resource}");
    }

    public function view(User $user, Model $model): bool
    {
        return $user->can("view_{$this->resource}");
    }

    public function create(User $user): bool
    {
        return $user->can("create_{$this->resource}");
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can("update_{$this->resource}");
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->can("delete_{$this->resource}");
    }

    public function deleteAny(User $user): bool
    {
        return $user->can("delete_{$this->resource}");
    }

    public function reorder(User $user): bool
    {
        return $user->can("update_{$this->resource}");
    }
}
