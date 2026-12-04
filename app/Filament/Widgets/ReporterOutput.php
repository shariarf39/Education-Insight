<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class ReporterOutput extends BaseWidget
{
    protected static ?string $heading = 'Reporter output (last 7 days)';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 1];

    public function table(Table $table): Table
    {
        return $table
            ->query(User::query()->where('is_reporter', true)
                ->withCount(['posts as week_posts' => fn (Builder $query) => $query->where('status', 'published')->where('published_at', '>=', now()->subDays(7))])
                ->orderByDesc('week_posts'))
            ->paginated([5])
            ->columns([
                Tables\Columns\TextColumn::make('name')->weight('semibold'),
                Tables\Columns\TextColumn::make('week_posts')->label('Posts')->badge(),
            ]);
    }
}
