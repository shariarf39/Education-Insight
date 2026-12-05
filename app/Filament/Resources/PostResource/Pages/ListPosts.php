<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Resources\PostResource;
use App\Filament\Resources\PostResource\Widgets\PostsOverview;
use App\Models\Post;
use App\Services\FacebookImporter;
use App\Support\Bangla;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class ListPosts extends ListRecords
{
    use \App\Filament\Concerns\HasPageDescription;

    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->facebookImportAction(),
            Actions\CreateAction::make()->label('Write news')->icon('heroicon-o-pencil-square'),
        ];
    }

    /** "Import from Facebook": pulls new posts from the newsroom page (drafts by default). */
    protected function facebookImportAction(): Actions\Action
    {
        $fb = app(FacebookImporter::class);

        return Actions\Action::make('importFacebook')
            ->label(__('Import from Facebook'))
            ->icon('heroicon-o-arrow-down-tray')
            ->color('gray')
            ->visible(fn () => auth()->user()->can('create_post'))
            ->modalIcon('heroicon-o-arrow-down-tray')
            ->modalHeading(__('Import from Facebook'))
            ->modalDescription($fb->isConfigured()
                ? __('New posts from your Facebook page are added as news. Posts already imported are skipped automatically.')
                : __('Facebook is not connected yet. Ask the administrator to follow Settings → Facebook.'))
            ->modalSubmitActionLabel(__('Import now'))
            ->modalSubmitAction(fn ($action) => $action->disabled(! $fb->isConfigured()))
            ->form([
                Forms\Components\Select::make('limit')->label(__('How many recent posts to check'))
                    ->options([10 => '10', 25 => '25', 50 => '50', 100 => '100'])->default(25)->required()->native(false),
                Forms\Components\Select::make('category')->label(__('Category'))
                    ->options(fn () => PostResource::categoryOptions())
                    ->default(fn () => (int) setting('facebook_import_category_id') ?: null)->searchable()
                    ->helperText(__('You can change the category of each post later.')),
                Forms\Components\Radio::make('status')->label(__('Save as'))
                    ->options(['draft' => __('Draft (review before publishing)'), 'published' => __('Publish immediately')])
                    ->default(fn () => setting('facebook_import_status', 'draft'))->required(),
            ])
            ->action(function (array $data) use ($fb) {
                try {
                    $r = $fb->import((int) $data['limit'], $data['status'] === 'published', filled($data['category'] ?? null) ? (int) $data['category'] : null);
                } catch (\Throwable $e) {
                    Notification::make()->danger()->title(__('Import failed'))->body($e->getMessage())->persistent()->send();

                    return;
                }
                Cache::forever('facebook_last_import', ['at' => now()->toIso8601String()] + Arr::except($r, 'posts'));
                Notification::make()->success()
                    ->title(__(':n new post(s) imported from Facebook', ['n' => Bangla::number($r['imported'])]))
                    ->body(__('Already imported: :e · Without text (skipped): :t · Failed: :f', [
                        'e' => Bangla::number($r['existing']), 't' => Bangla::number($r['empty']), 'f' => Bangla::number($r['failed']),
                    ]))->send();
            });
    }

    protected function getHeaderWidgets(): array
    {
        return [PostsOverview::class];
    }

    public function getTabs(): array
    {
        $icons = [
            Post::STATUS_DRAFT => ['heroicon-m-pencil', 'gray'],
            Post::STATUS_PENDING => ['heroicon-m-clock', 'warning'],
            Post::STATUS_APPROVED => ['heroicon-m-check', 'info'],
            Post::STATUS_SCHEDULED => ['heroicon-m-calendar-days', 'info'],
            Post::STATUS_PUBLISHED => ['heroicon-m-globe-alt', 'success'],
            Post::STATUS_ARCHIVED => ['heroicon-m-archive-box', 'gray'],
        ];
        $counts = PostResource::getEloquentQuery()->withoutEagerLoads()->whereNull('deleted_at')
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        $tabs = ['all' => Tab::make(__('All'))->icon('heroicon-m-squares-2x2')];
        foreach ($icons as $status => [$icon, $color]) {
            $tabs[$status] = Tab::make(__(Post::STATUSES[$status]))
                ->icon($icon)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status)->whereNull('deleted_at'))
                ->badge(($counts[$status] ?? 0) ? \App\Support\Bangla::number($counts[$status]) : null)
                ->badgeColor($color);
        }
        $tabs['trash'] = Tab::make(__('Trash'))->icon('heroicon-m-trash')->modifyQueryUsing(fn (Builder $query) => $query->onlyTrashed());

        return $tabs;
    }
}
