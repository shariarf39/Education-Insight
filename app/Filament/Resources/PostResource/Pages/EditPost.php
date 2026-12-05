<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Resources\PostResource;
use App\Models\Post;
use App\Services\PostService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    use Concerns\WriterTools;

    protected static string $resource = PostResource::class;

    public ?string $lockedByName = null;

    public ?string $lastAutosave = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $service = app(PostService::class);
        if ($other = $service->lockedByOther($this->record, auth()->user())) {
            $this->lockedByName = $other->name;
            Notification::make()->warning()->persistent()
                ->title("{$other->name} is editing this post")
                ->body(__('Saving now may overwrite their changes. Coordinate before saving.'))
                ->send();
        } else {
            $service->lock($this->record, auth()->user());
        }
    }

    /** Called every 30 seconds from the form (wire:poll): keeps the lock alive and stores an autosave revision. */
    public function autosave(): void
    {
        $service = app(PostService::class);
        if (! $this->lockedByName) {
            $service->lock($this->record, auth()->user());
        }

        $normalise = fn (array $a) => array_map(fn ($value) => (string) $value, $a);
        $fields = $normalise(collect($this->form->getRawState())->only(Post::REVISION_FIELDS)->all());
        $current = $normalise(collect($this->record->only(Post::REVISION_FIELDS))->only(array_keys($fields))->all());
        if ($fields == $current) {
            return; // no unsaved changes
        }
        $last = $this->record->revisions()->where('is_autosave', true)->where('user_id', auth()->id())->first();
        if ($last && $normalise((array) $last->data) == $fields) {
            return; // already autosaved this state
        }

        $this->record->revisions()->where('is_autosave', true)->where('user_id', auth()->id())->delete();
        $this->record->revisions()->create(['user_id' => auth()->id(), 'data' => $fields, 'note' => 'Autosave', 'is_autosave' => true]);
        $this->lastAutosave = now()->format('h:i:s A');
    }

    protected function getHeaderActions(): array
    {
        $service = app(PostService::class);

        return [
            $this->headerSaveAction('save', __('Save changes')),
            $this->focusModeAction(),
            Actions\Action::make('preview')->icon('heroicon-o-eye')->color('gray')
                ->url(fn () => $this->record->url('bn').($this->record->isPublished() ? '' : '?preview=1'), shouldOpenInNewTab: true),

            Actions\Action::make('submit')->label('Submit for review')->icon('heroicon-o-paper-airplane')->color('warning')
                ->visible(fn () => $this->record->status === Post::STATUS_DRAFT)
                ->requiresConfirmation()
                ->action(function () use ($service) {
                    $this->save(false);
                    $service->submitForReview($this->record);
                    Notification::make()->success()->title(__('Submitted for review'))->send();
                    $this->refreshFormData(['status']);
                }),

            Actions\Action::make('approve')->icon('heroicon-o-check')->color('info')
                ->visible(fn () => $this->record->status === Post::STATUS_PENDING && auth()->user()->can('approve_post'))
                ->form([Forms\Components\Textarea::make('notes')->label('Editor notes')])
                ->action(function (array $data) use ($service) {
                    $service->approve($this->record, auth()->user(), $data['notes'] ?? null);
                    Notification::make()->success()->title(__('Approved'))->send();
                    $this->refreshFormData(['status', 'editor_notes']);
                }),

            Actions\Action::make('reject')->label('Send back')->icon('heroicon-o-arrow-uturn-left')->color('danger')
                ->visible(fn () => in_array($this->record->status, [Post::STATUS_PENDING, Post::STATUS_APPROVED], true) && auth()->user()->can('approve_post'))
                ->form([Forms\Components\Textarea::make('notes')->label('What needs to change?')->required()])
                ->action(function (array $data) use ($service) {
                    $service->reject($this->record, auth()->user(), $data['notes']);
                    Notification::make()->warning()->title(__('Sent back to draft'))->send();
                    $this->refreshFormData(['status', 'editor_notes']);
                }),

            Actions\Action::make('publish')->icon('heroicon-o-rocket-launch')->color('success')
                ->visible(fn () => $this->record->status !== Post::STATUS_PUBLISHED && auth()->user()->can('publish_post'))
                ->form([Forms\Components\DateTimePicker::make('at')->label('Schedule for (leave empty to publish now)')->seconds(false)->native(false)->minDate(now())])
                ->action(function (array $data) use ($service) {
                    $this->save(false);
                    $service->publish($this->record, auth()->user(), filled($data['at'] ?? null) ? \Illuminate\Support\Carbon::parse($data['at']) : null);
                    Notification::make()->success()->title($this->record->status === Post::STATUS_SCHEDULED ? 'Scheduled' : 'Published')->send();
                    $this->refreshFormData(['status', 'published_at']);
                }),

            Actions\ActionGroup::make([
                Actions\Action::make('duplicate')->icon('heroicon-o-document-duplicate')->requiresConfirmation()
                    ->action(fn () => redirect(PostResource::getUrl('edit', ['record' => $service->duplicate($this->record, auth()->user())]))),
                Actions\Action::make('archive')->icon('heroicon-o-archive-box')->requiresConfirmation()
                    ->visible(fn () => auth()->user()->can('publish_post') && $this->record->status !== Post::STATUS_ARCHIVED)
                    ->action(function () use ($service) {
                        $service->archive($this->record);
                        $this->refreshFormData(['status']);
                    }),
                Actions\DeleteAction::make(),
            ]),
        ];
    }

    protected function getSaveFormAction(): Actions\Action
    {
        return parent::getSaveFormAction()->label(__('Save changes'))->icon('heroicon-m-check');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! array_key_exists($data['status'] ?? '', PostResource::allowedStatuses())) {
            $data['status'] = $this->record->status;
        }
        if (in_array($data['status'], [Post::STATUS_PUBLISHED, Post::STATUS_SCHEDULED, Post::STATUS_APPROVED], true) && ! $this->record->approved_by) {
            $data['approved_by'] = auth()->id();
        }

        return $data;
    }

    protected function beforeSave(): void
    {
        // Snapshot the previous version so it can be compared/restored.
        if ($this->record->wasRecentlyCreated === false) {
            app(PostService::class)->snapshot($this->record->fresh(), auth()->user(), 'Before save');
        }
    }

    protected function afterSave(): void
    {
        $post = $this->record;
        if ($post->primary_category_id && ! $post->categories()->whereKey($post->primary_category_id)->exists()) {
            $post->categories()->attach($post->primary_category_id);
        }
        // Update alt text of an existing featured image.
        $alt = $this->data['featured_alt'] ?? null;
        if (($media = $post->getFirstMedia('featured')) && $media->getCustomProperty('alt') !== $alt) {
            $media->setCustomProperty('alt', $alt)->save();
        }
        $post->revisions()->where('is_autosave', true)->delete();
        // Keep the last 50 revisions.
        $keep = $post->revisions()->limit(50)->pluck('id');
        $post->revisions()->whereNotIn('id', $keep)->delete();
    }

    public function getSubheading(): ?string
    {
        return $this->lockedByName ? "⚠ {$this->lockedByName} is also editing this post." : null;
    }
}
