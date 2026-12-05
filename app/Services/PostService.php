<?php

namespace App\Services;

use App\Models\Post;
use App\Models\PostRevision;
use App\Models\Redirect;
use App\Models\User;
use App\Support\Bangla;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Mews\Purifier\Facades\Purifier;

/**
 * Business logic for the editorial workflow:
 * Draft → Pending Review → Approved → Scheduled/Published → Archived.
 */
class PostService
{
    public const LOCK_MINUTES = 2;

    /** Normalise fields before save: slug, sanitised HTML, reading time. */
    public function prepare(Post $post): void
    {
        foreach (['title_bn', 'title_en', 'shoulder_bn', 'shoulder_en'] as $field) {
            if (filled($post->{$field})) {
                $post->{$field} = trim(preg_replace('/\s+/u', ' ', $post->{$field}));
            }
        }
        if (blank($post->slug)) {
            $post->slug = Bangla::slug($post->title_bn, (bool) setting('transliterate_slugs', false));
        } else {
            $post->slug = Bangla::slug($post->slug);
        }
        if (filled($post->title_en) && blank($post->slug_en)) {
            $post->slug_en = Bangla::slug($post->title_en, true);
        }
        foreach (['body_bn', 'body_en'] as $field) {
            if ($post->isDirty($field) && filled($post->{$field})) {
                $post->{$field} = Purifier::clean($post->{$field}, 'news');
            }
        }
        $post->reading_time = Bangla::readingTime($post->body_bn);

        if ($post->status === Post::STATUS_SCHEDULED && $post->published_at && $post->published_at->lte(now())) {
            $post->status = Post::STATUS_PUBLISHED;
        }
        if ($post->status === Post::STATUS_PUBLISHED && ! $post->published_at) {
            $post->published_at = now();
        }
    }

    /** Called after an update: 301 for changed URLs, cache busting. */
    public function afterSave(Post $post): void
    {
        if ($post->wasChanged(['slug', 'primary_category_id']) && $post->getOriginal('status') === Post::STATUS_PUBLISHED) {
            $oldCategory = \App\Models\Category::find($post->getOriginal('primary_category_id'));
            $old = '/'.($oldCategory?->slug ?? 'news').'/'.$post->id.'/'.$post->getOriginal('slug');
            $new = $post->path();
            if (rawurldecode($old) !== rawurldecode($new)) {
                Redirect::updateOrCreate(['from_path' => rawurldecode($old)], ['to_path' => rawurldecode($new), 'status_code' => 301, 'is_active' => true]);
                Redirect::where('to_path', rawurldecode($old))->update(['to_path' => rawurldecode($new)]);
                cache()->forget('redirects_map');
            }
        }
        if ($post->status === Post::STATUS_PUBLISHED || $post->getOriginal('status') === Post::STATUS_PUBLISHED) {
            ContentCache::bump();
        }
    }

    public function snapshot(Post $post, ?User $user = null, ?string $note = null, bool $autosave = false): PostRevision
    {
        return $post->revisions()->create([
            'user_id' => $user?->id ?? auth()->id(),
            'data' => array_merge($post->only(Post::REVISION_FIELDS), [
                'category_ids' => $post->categories()->pluck('categories.id')->all(),
                'tag_ids' => $post->tags()->pluck('tags.id')->all(),
            ]),
            'note' => $note,
            'is_autosave' => $autosave,
        ]);
    }

    public function restore(Post $post, PostRevision $revision): Post
    {
        $this->snapshot($post, note: 'Before restoring revision #'.$revision->id);
        $post->fill(collect($revision->data)->only(Post::REVISION_FIELDS)->all())->save();
        if (isset($revision->data['tag_ids'])) {
            $post->tags()->sync($revision->data['tag_ids']);
        }

        return $post;
    }

    public function submitForReview(Post $post): void
    {
        $post->update(['status' => Post::STATUS_PENDING]);

        $editors = User::where('type', 'staff')->where('is_active', true)->where('id', '!=', auth()->id())->get()
            ->filter(fn (User $u) => $u->can('approve_post'));
        $this->notify($editors, $post, 'New post waiting for review', 'heroicon-o-inbox-arrow-down', 'warning', auth()->user()?->name);
    }

    public function approve(Post $post, User $editor, ?string $notes = null): void
    {
        $post->update(['status' => Post::STATUS_APPROVED, 'approved_by' => $editor->id, 'editor_notes' => $notes ?? $post->editor_notes]);
        $this->notifyAuthor($post, $editor, 'Your post was approved', 'heroicon-o-check-badge', 'success', $notes);
    }

    public function reject(Post $post, User $editor, string $notes): void
    {
        $post->update(['status' => Post::STATUS_DRAFT, 'editor_notes' => $notes]);
        $this->notifyAuthor($post, $editor, 'Your post was sent back', 'heroicon-o-arrow-uturn-left', 'danger', $notes);
    }

    /** Database notifications (bell icon in the admin panel). */
    protected function notify(iterable $users, Post $post, string $title, string $icon, string $color, ?string $body = null): void
    {
        $users = collect($users)->filter();
        if ($users->isEmpty()) {
            return;
        }
        rescue(fn () => \Filament\Notifications\Notification::make()
            ->title(__($title))
            ->body(\Illuminate\Support\Str::limit($post->title_bn, 90).($body ? ' — '.$body : ''))
            ->icon($icon)->iconColor($color)
            ->actions([
                \Filament\Notifications\Actions\Action::make('open')->label(__('Open post'))->button()->markAsRead()
                    ->url(\App\Filament\Resources\PostResource::getUrl('edit', ['record' => $post], panel: 'admin')),
            ])
            ->sendToDatabase($users), report: false);
    }

    protected function notifyAuthor(Post $post, User $editor, string $title, string $icon, string $color, ?string $notes = null): void
    {
        $author = $post->author;
        if ($author && $author->id !== $editor->id) {
            $this->notify([$author], $post, $title, $icon, $color, $notes);
        }
    }

    public function publish(Post $post, User $editor, ?Carbon $at = null): void
    {
        $scheduled = $at && $at->isFuture();
        $post->update([
            'status' => $scheduled ? Post::STATUS_SCHEDULED : Post::STATUS_PUBLISHED,
            'published_at' => $at ?? ($post->published_at && $post->published_at->isPast() && $post->status === Post::STATUS_PUBLISHED ? $post->published_at : now()),
            'approved_by' => $post->approved_by ?? $editor->id,
        ]);
        if (! $scheduled) {
            $this->notifyAuthor($post, $editor, 'Your post was published', 'heroicon-o-rocket-launch', 'success');
        }
    }

    public function archive(Post $post): void
    {
        $post->update(['status' => Post::STATUS_ARCHIVED]);
    }

    /** Publish all scheduled posts whose time has come (run every minute). */
    public function publishDue(): int
    {
        $posts = Post::where('status', Post::STATUS_SCHEDULED)->where('published_at', '<=', now())->get();
        foreach ($posts as $post) {
            $post->update(['status' => Post::STATUS_PUBLISHED]);
        }

        return $posts->count();
    }

    public function duplicate(Post $post, User $user): Post
    {
        return DB::transaction(function () use ($post, $user) {
            $copy = $post->replicate(['views_count', 'locked_by', 'locked_at', 'published_at', 'approved_by']);
            $copy->title_bn = $post->title_bn.' (কপি)';
            $copy->slug = $post->slug.'-copy-'.now()->format('His');
            $copy->status = Post::STATUS_DRAFT;
            $copy->author_id = $user->id;
            $copy->save();
            $copy->categories()->sync($post->categories->pluck('id'));
            $copy->tags()->sync($post->tags->pluck('id'));
            $copy->reporters()->sync($post->reporters->pluck('id'));
            if ($media = $post->getFirstMedia('featured')) {
                $media->copy($copy, 'featured');
            }

            return $copy;
        });
    }

    /* ---------- Post locking ---------- */

    public function lock(Post $post, User $user): void
    {
        Post::whereKey($post->id)->update(['locked_by' => $user->id, 'locked_at' => now()]);
    }

    public function unlock(Post $post, User $user): void
    {
        Post::whereKey($post->id)->where('locked_by', $user->id)->update(['locked_by' => null, 'locked_at' => null]);
    }

    /** Returns the other user currently editing, if any. */
    public function lockedByOther(Post $post, User $user): ?User
    {
        $post->refresh();
        if ($post->locked_by && $post->locked_by !== $user->id && $post->locked_at?->gt(now()->subMinutes(self::LOCK_MINUTES))) {
            return $post->lockedBy;
        }

        return null;
    }
}
