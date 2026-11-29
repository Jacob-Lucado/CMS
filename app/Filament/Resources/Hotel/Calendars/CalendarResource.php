<?php

namespace App\Filament\Resources\Hotel\Calendars;

use App\Filament\Concerns\RequiresEmulatorDriver;
use App\Filament\Resources\Hotel\Calendars\Pages\ManageCalendars;
use App\Models\CampaignCalendar;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Event calendars (PlusEMU): one door a day, opened in the hotel or on the website. Each door gives one of the prizes at random.
 */
class CalendarResource extends Resource
{
    use RequiresEmulatorDriver;

    protected static ?string $model = CampaignCalendar::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|\UnitEnum|null $navigationGroup = 'Hotel';

    protected static ?string $slug = 'hotel/calendars';

    protected static function requiredEmulatorDriver(): string
    {
        return 'plus';
    }

    public static function getNavigationLabel(): string
    {
        return __('Calendars');
    }

    public static function getModelLabel(): string
    {
        return __('calendar');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextInput::make('name')->label(__('Name'))->required()->maxLength(64)->unique(ignoreRecord: true)
                    ->helperText(__('Shown as the calendar title.')),
                TextInput::make('image')->label(__('Picture in the hotel'))->maxLength(255)->default('')->dehydrateStateUsing(fn (?string $state): string => $state ?? ''),
                DateTimePicker::make('starts_at')->label(__('Starts'))->required()->seconds(false)->timezone('UTC')
                    ->helperText(__('In UTC. Day 1 opens at this time, and a new door every 24 hours.')),
                TextInput::make('days')->label(__('Days'))->required()->integer()->minValue(1)->maxValue(366)->default(24),
                Toggle::make('enabled')->label(__('Running'))->default(true),
                Toggle::make('lock_expired')->label(__('Close doors older than two days'))->default(true),
                TextInput::make('hc_duckets_multiplier')->label(__('Ducket bonus for HC members'))->numeric()->minValue(0)->default(2),
            ]),
            Repeater::make('rewards')->relationship()->label(__('Prizes'))->defaultItems(1)->minItems(1)->columnSpanFull()
                ->helperText(__('Each door gives one of these at random.'))
                ->schema([
                    Grid::make(4)->schema([
                        TextInput::make('product_name')->label(__('Name in the hotel'))->required()->maxLength(255)->columnSpan(2)
                            ->helperText(__('For example credits_50, or a furni name for a furni prize.')),
                        TextInput::make('custom_image')->label(__('Picture'))->maxLength(255)->default('')->dehydrateStateUsing(fn (?string $state): string => $state ?? '')->columnSpan(2),
                        TextInput::make('credits')->label(__('Credits'))->integer()->minValue(0)->default(0),
                        TextInput::make('duckets')->label(__('Duckets'))->integer()->minValue(0)->default(0),
                        TextInput::make('diamonds')->label(__('Diamonds'))->integer()->minValue(0)->default(0),
                        TextInput::make('hc_days')->label(__('HC days'))->integer()->minValue(0)->maxValue(36500)->default(0),
                        TextInput::make('badge')->label(__('Badge code'))->maxLength(50)->default('')->dehydrateStateUsing(fn (?string $state): string => $state ?? ''),
                        TextInput::make('item_id')->label(__('Furni id'))->integer()->minValue(0)->default(0)
                            ->helperText(__('The id from the furniture list. 0 for none.')),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable(),
                TextColumn::make('starts_at')->label(__('Starts (UTC)'))->dateTime()->sortable(),
                TextColumn::make('days')->label(__('Days')),
                TextColumn::make('rewards_count')->counts('rewards')->label(__('Prizes')),
                IconColumn::make('enabled')->label(__('Running'))->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCalendars::route('/')];
    }
}
