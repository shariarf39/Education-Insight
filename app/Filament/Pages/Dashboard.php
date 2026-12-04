<?php

namespace App\Filament\Pages;

use App\Filament\Resources\PostResource;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-pie';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('write')->label('Write news')->icon('heroicon-o-pencil-square')->url(PostResource::getUrl('create'))
                ->visible(fn () => auth()->user()->can('create_post')),
        ];
    }

    public function getColumns(): int|string|array
    {
        return ['md' => 2, 'xl' => 3];
    }
}
