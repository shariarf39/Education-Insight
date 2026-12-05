<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AdResource\Pages;
use App\Models\Ad;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AdResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Ad::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Monetisation';

    protected static ?string $navigationLabel = 'Ad manager';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->required()->helperText(__('Internal name / advertiser')),
            Forms\Components\Select::make('ad_position_id')->label('Position')->relationship('position', 'name')->required()->preload(),
            Forms\Components\ToggleButtons::make('type')->options(['image' => 'Image banner', 'code' => 'AdSense / HTML code'])->default('image')->inline()->live()->required(),
            Forms\Components\ToggleButtons::make('device')->options(['all' => 'All devices', 'desktop' => 'Desktop only', 'mobile' => 'Mobile only'])->default('all')->inline(),
            SpatieMediaLibraryFileUpload::make('image')->collection('image')->image()->maxSize(4096)
                ->visible(fn (Get $get) => $get('type') === 'image')->required(fn (Get $get) => $get('type') === 'image')->columnSpanFull(),
            Forms\Components\TextInput::make('url')->label('Click-through URL')->url()->visible(fn (Get $get) => $get('type') === 'image'),
            Forms\Components\Textarea::make('code')->label('Ad code (AdSense / third-party HTML)')->rows(6)->columnSpanFull()
                ->visible(fn (Get $get) => $get('type') === 'code')->required(fn (Get $get) => $get('type') === 'code')
                ->helperText(__('Only paste code from trusted ad networks — it is rendered as-is.')),
            Forms\Components\DateTimePicker::make('starts_at')->native(false)->seconds(false),
            Forms\Components\DateTimePicker::make('ends_at')->native(false)->seconds(false)->after('starts_at'),
            Forms\Components\TextInput::make('priority')->numeric()->default(0)->helperText(__('Higher priority ads are preferred when rotating.')),
            Forms\Components\Toggle::make('is_active')->default(true)->inline(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['position', 'media']))
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('image')->collection('image')->label('')->height(40),
                Tables\Columns\TextColumn::make('title')->searchable()->weight('semibold'),
                Tables\Columns\TextColumn::make('position.name')->badge(),
                Tables\Columns\TextColumn::make('device')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('impressions')->numeric()->sortable(),
                Tables\Columns\TextColumn::make('clicks')->numeric()->sortable(),
                Tables\Columns\TextColumn::make('ctr')->label('CTR')->state(fn (Ad $r) => $r->ctr().'%'),
                Tables\Columns\TextColumn::make('ends_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::short($state))->placeholder('No end')
                    ->color(fn (Ad $r) => $r->ends_at?->isPast() ? 'danger' : null),
                Tables\Columns\ToggleColumn::make('is_active'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('ad_position_id')->label('Position')->relationship('position', 'name'),
                Tables\Filters\Filter::make('running')->query(fn ($query) => $query->running()),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\ReplicateAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAds::route('/')];
    }
}
