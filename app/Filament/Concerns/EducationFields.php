<?php

namespace App\Filament\Concerns;

use AmidEsfahani\FilamentTinyEditor\TinyEditor;
use App\Support\Bangla;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Set;

/** Shared form fields for structured education content types. */
trait EducationFields
{
    protected static function titleFields(): array
    {
        return [
            Forms\Components\TextInput::make('title_bn')->label('Title (Bangla)')->required()->maxLength(255)->columnSpanFull()
                ->live(onBlur: true)->afterStateUpdated(fn (Set $set, $state, string $operation) => $operation === 'create' ? $set('slug', Bangla::slug((string) $state, true).'-'.now()->format('ymd')) : null),
            Forms\Components\TextInput::make('title_en')->label('Title (English)')->maxLength(255),
            Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(160),
        ];
    }

    protected static function pdfField(string $collection = 'attachments', bool $multiple = false): SpatieMediaLibraryFileUpload
    {
        $field = SpatieMediaLibraryFileUpload::make($collection)->label('PDF / image file')->collection($collection)
            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])->maxSize(20480)->downloadable()->openable();

        return $multiple ? $field->multiple()->reorderable() : $field;
    }

    protected static function bodyField(): TinyEditor
    {
        return TinyEditor::make('body')->label('Details')->profile('news')->fileAttachmentsDisk('public')->fileAttachmentsDirectory('editor')->columnSpanFull();
    }
}
