<?php

namespace App\Filament\Resources;

use AmidEsfahani\FilamentTinyEditor\TinyEditor;
use App\Filament\Resources\PageResource\Pages;
use App\Models\Page;
use App\Support\Bangla;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PageResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Page::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Pages (CMS)';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('title_bn')->label('Title (Bangla)')->required()
                    ->live(onBlur: true)->afterStateUpdated(fn (Set $set, $state, string $operation) => $operation === 'create' ? $set('slug', Bangla::slug((string) $state, true)) : null),
                Forms\Components\TextInput::make('title_en')->label('Title (English)'),
                Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true)->prefix('/p/'),
                Forms\Components\Select::make('template')->options(['default' => 'Default', 'contact' => 'Contact form', 'advertise' => 'Advertise (rate card)', 'team' => 'Team / editorial board'])->default('default'),
                Forms\Components\Toggle::make('show_in_footer')->default(true),
                Forms\Components\Toggle::make('is_active')->default(true),
                Forms\Components\TextInput::make('order')->numeric()->default(0),
            ]),
            Forms\Components\Tabs::make()->tabs([
                Forms\Components\Tabs\Tab::make(__('বাংলা'))->schema([TinyEditor::make('body_bn')->hiddenLabel()->profile('news')->fileAttachmentsDisk('public')->fileAttachmentsDirectory('editor')->minHeight(400)]),
                Forms\Components\Tabs\Tab::make(__('English'))->schema([TinyEditor::make('body_en')->hiddenLabel()->profile('news')->fileAttachmentsDisk('public')->fileAttachmentsDirectory('editor')->minHeight(400)]),
                Forms\Components\Tabs\Tab::make(__('SEO'))->schema([
                    Forms\Components\TextInput::make('seo_title')->maxLength(70),
                    Forms\Components\Textarea::make('seo_description')->maxLength(160),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->reorderable('order')->defaultSort('order')->columns([
            Tables\Columns\TextColumn::make('title_bn')->label('Title')->weight('semibold')->searchable(),
            Tables\Columns\TextColumn::make('slug')->color('gray'),
            Tables\Columns\TextColumn::make('template')->badge(),
            Tables\Columns\ToggleColumn::make('show_in_footer')->label('Footer'),
            Tables\Columns\ToggleColumn::make('is_active'),
        ])->actions([
            Tables\Actions\Action::make('open')->icon('heroicon-o-arrow-top-right-on-square')->iconButton()->url(fn (Page $r) => $r->url(), true),
            Tables\Actions\EditAction::make(),
            Tables\Actions\DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
