<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PostPolicy extends ResourcePolicy
{
    protected string $resource = 'post';

    protected function isOwn(User $user, Post $post): bool
    {
        return $post->author_id === $user->id || $post->reporters->contains('id', $user->id);
    }

    public function view(User $user, Model $post): bool
    {
        return $user->can('view_post') && ($user->can('edit_others_post') || $this->isOwn($user, $post));
    }

    /**
     * Reporters/contributors may edit only their own posts, and only before publication.
     */
    public function update(User $user, Model $post): bool
    {
        if (! $user->can('update_post')) {
            return false;
        }
        if ($user->can('edit_others_post')) {
            return true;
        }

        return $this->isOwn($user, $post) && in_array($post->status, [Post::STATUS_DRAFT, Post::STATUS_PENDING], true);
    }

    public function delete(User $user, Model $post): bool
    {
        return $user->can('delete_post') || ($this->isOwn($user, $post) && $post->status === Post::STATUS_DRAFT && $user->can('create_post'));
    }

    public function restore(User $user, Model $post): bool
    {
        return $user->can('restore_post');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_post');
    }

    public function forceDelete(User $user, Model $post): bool
    {
        return $user->can('force_delete_post');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_post');
    }

    public function publish(User $user, ?Post $post = null): bool
    {
        return $user->can('publish_post');
    }

    public function approve(User $user, ?Post $post = null): bool
    {
        return $user->can('approve_post');
    }

    public function replicate(User $user, Model $post): bool
    {
        return $user->can('create_post');
    }
}
