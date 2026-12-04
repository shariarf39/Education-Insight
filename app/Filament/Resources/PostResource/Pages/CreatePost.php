<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Resources\PostResource;
use App\Models\Post;
use App\Services\PostService;
use Filament\Resources\Pages\CreateRecord;

class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = auth()->id();
        if (! array_key_exists($data['status'] ?? '', PostResource::allowedStatuses())) {
            $data['status'] = Post::STATUS_DRAFT;
        }
        if (in_array($data['status'], [Post::STATUS_APPROVED, Post::STATUS_PUBLISHED, Post::STATUS_SCHEDULED], true)) {
            $data['approved_by'] = auth()->id();
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $post = $this->record;
        if ($post->primary_category_id && ! $post->categories()->whereKey($post->primary_category_id)->exists()) {
            $post->categories()->attach($post->primary_category_id);
        }
        app(PostService::class)->snapshot($post, auth()->user(), 'Created');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
