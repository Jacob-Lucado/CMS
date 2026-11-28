<?php

namespace App\Filament\Resources\Hotel\TvPlaylist;

use App\Filament\Concerns\RequiresEmulatorDriver;
use App\Filament\Resources\Hotel\TvPlaylist\Pages\ManageTvPlaylist;
use App\Models\TvPlaylistEntry;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The videos players can pick on a Video Screen (PlusEMU). Turn a video off or delete it to take it off every screen.
 */
class TvPlaylistResource extends Resource
{
    use RequiresEmulatorDriver;

    protected static ?string $model = TvPlaylistEntry::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tv';

    protected static string|\UnitEnum|null $navigationGroup = 'Hotel';

    protected static ?string $slug = 'hotel/tv-playlist';

    protected static function requiredEmulatorDriver(): string
    {
        return 'plus';
    }

    public static function getNavigationLabel(): string
    {
        return __('TV playlist');
    }

    public static function getModelLabel(): string
    {
        return __('video');
    }

    public static function getPluralModelLabel(): string
    {
        return __('videos');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('youtube_id')
                ->label(__('YouTube video'))
                ->helperText(__('The 11 character id, or paste the whole link.'))
                ->required()
                ->maxLength(300)
                ->dehydrateStateUsing(fn (?string $state): string => TvPlaylistEntry::videoIdFrom((string) $state) ?? (string) $state)
                ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (TvPlaylistEntry::videoIdFrom((string) $value) === null) {
                        $fail(__('That is not a YouTube link.'));
                    }
                }),

            TextInput::make('title')
                ->label(__('Title'))
                ->maxLength(100)
                ->required(),

            TextInput::make('description')
                ->label(__('Description'))
                ->maxLength(150)
                ->default(''),

            Toggle::make('enabled')
                ->label(__('Shown on the Video Screens'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('')
                    ->state(fn (TvPlaylistEntry $record): string => $record->thumbnail())
                    ->width(96)
                    ->height(54),

                TextColumn::make('title')
                    ->label(__('Title'))
                    ->searchable(),

                TextColumn::make('description')
                    ->label(__('Added by'))
                    ->searchable()
                    ->placeholder('-'),

                IconColumn::make('enabled')
                    ->label(__('Shown'))
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTvPlaylist::route('/'),
        ];
    }
}
