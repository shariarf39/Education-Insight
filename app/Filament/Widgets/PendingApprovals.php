<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PostResource;
use App\Models\Post;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PendingApprovals extends BaseWidget
{
    public function getTableHeading(): ?string
    {
        return __('Waiting for review');
    }

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 1];

    public static function canView(): bool
    {
        return auth()->user()?->can('approve_post') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Post::query()->where('status', Post::STATUS_PENDING)->with('author')->latest('updated_at'))
            ->paginated([5])
            ->emptyStateHeading(__('Nothing waiting 🎉'))
            ->columns([
                Tables\Columns\TextColumn::make('title_bn')->label('Headline')->limit(32)->wrap()->weight('semibold')
                    ->url(fn (Post $r) => PostResource::getUrl('edit', ['record' => $r])),
                Tables\Columns\TextColumn::make('author.name')->label('By'),
            ]);
    }
}
