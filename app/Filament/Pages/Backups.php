<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Database + media backups (spatie/laravel-backup), downloadable from the admin. */
class Backups extends Page
{
    use \App\Filament\Concerns\TranslatesPageLabels;
    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.backups';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage_backups') ?? false;
    }

    protected function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk(config('backup.backup.destination.disks')[0] ?? 'local');
    }

    public function backups(): array
    {
        $dir = config('backup.backup.name');

        return collect($this->disk()->files($dir))
            ->filter(fn ($f) => str_ends_with($f, '.zip'))
            ->map(fn ($f) => ['path' => $f, 'name' => basename($f), 'size' => $this->disk()->size($f), 'date' => $this->disk()->lastModified($f)])
            ->sortByDesc('date')->values()->all();
    }

    public function download(string $path): StreamedResponse
    {
        abort_unless(static::canAccess() && str_starts_with($path, config('backup.backup.name').'/') && ! str_contains($path, '..'), 403);

        return $this->disk()->download($path);
    }

    public function delete(string $path): void
    {
        abort_unless(static::canAccess() && str_starts_with($path, config('backup.backup.name').'/') && ! str_contains($path, '..'), 403);
        $this->disk()->delete($path);
        Notification::make()->success()->title(__('Backup deleted'))->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runDb')->label('Back up database now')->icon('heroicon-o-circle-stack')->requiresConfirmation()
                ->action(fn () => $this->run(['--only-db' => true])),
            Action::make('runFull')->label('Full backup (DB + media)')->icon('heroicon-o-archive-box-arrow-down')->color('gray')->requiresConfirmation()
                ->modalDescription(__('May take several minutes for large media libraries. For big sites, rely on the nightly scheduled backup.'))
                ->action(fn () => $this->run([])),
        ];
    }

    protected function run(array $options): void
    {
        @set_time_limit(600);
        $code = Artisan::call('backup:run', $options + ['--disable-notifications' => true]);
        $code === 0
            ? Notification::make()->success()->title(__('Backup completed'))->send()
            : Notification::make()->danger()->title(__('Backup failed'))->body(str(Artisan::output())->limit(500))->persistent()->send();
    }
}
