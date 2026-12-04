<?php

namespace App\Observers;

use App\Models\Post;
use App\Services\ContentCache;
use App\Services\PostService;

class PostObserver
{
    public function __construct(protected PostService $posts) {}

    public function saving(Post $post): void
    {
        $this->posts->prepare($post);
    }

    public function saved(Post $post): void
    {
        $this->posts->afterSave($post);
    }

    public function deleted(Post $post): void
    {
        ContentCache::bump();
    }

    public function restored(Post $post): void
    {
        ContentCache::bump();
    }
}
