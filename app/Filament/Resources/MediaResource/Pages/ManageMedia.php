<?php

namespace App\Filament\Resources\MediaResource\Pages;

use App\Filament\Resources\MediaResource;
use App\Models\MediaAsset;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Storage;

class ManageMedia extends ManageRecords
{
    use \App\Filament\Concerns\HasPageDescription;

    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('upload')->label('Upload files')->icon('heroicon-o-arrow-up-tray')
                ->visible(fn () => auth()->user()->can('create_media'))
                ->form([
                    Forms\Components\TextInput::make('folder')->default('general')->datalist(MediaResource::folders())->required(),
                    Forms\Components\FileUpload::make('files')->multiple()->disk('local')->directory('media-uploads')->required()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'])->maxSize(15360)
                        ->imageEditor(),
                ])
                ->action(function (array $data) {
                    foreach ($data['files'] as $path) {
                        $asset = MediaAsset::create(['title' => basename($path), 'folder' => $data['folder'], 'user_id' => auth()->id()]);
                        $asset->addMedia(Storage::disk('local')->path($path))
                            ->withCustomProperties(['folder' => $data['folder'], 'alt' => ''])
                            ->toMediaCollection('file');
                    }
                    Notification::make()->success()->title(count($data['files']).' file(s) uploaded')->send();
                }),
        ];
    }
}
