<?php

namespace App\Filament\Pages;

use App\Emulator\Emulator;
use App\Exceptions\RconConnectionException;
use App\Services\Hotel\HotelControl;
use App\Services\Hotel\OlympusSettings as Settings;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use LogicException;

/**
 * Everything the Olympus client and its game server plugin need from the hotel, on one page.
 */
class OlympusSettings extends Page
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|\UnitEnum|null $navigationGroup = 'Hotel';

    protected static ?string $slug = 'hotel/olympus';

    protected string $view = 'filament.pages.olympus-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Emulator::driver() === 'plus' && hasHousekeepingPermission('manage_hotel');
    }

    public static function getNavigationLabel(): string
    {
        return __('Olympus settings');
    }

    public function getTitle(): string
    {
        return __('Olympus settings');
    }

    public function mount(): void
    {
        $this->getSchema('form')?->fill(app(Settings::class)->load());
    }

    /** @return array<int, string> */
    private static function currencies(): array
    {
        return [-1 => __('Credits'), 0 => __('Duckets'), 5 => __('Diamonds')];
    }

    public function form(Schema $schema): Schema
    {
        $clientSaves = app(Settings::class)->canSaveClient();

        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('olympus')->tabs([
                    Tab::make(__('Client'))->schema([
                        Section::make(__('Client'))
                            ->description($clientSaves
                                ? __('Players get these the next time they open the hotel.')
                                : __('This hotel has no place to keep client settings, so they cannot be changed here.'))
                            ->disabled(! $clientSaves)
                            ->schema([
                                TextInput::make('gif_key')
                                    ->label(__('Klipy app key'))
                                    ->helperText(__('Turns on the GIF picker in chat. Get a free key at klipy.com.'))
                                    ->password()->revealable()->maxLength(200),
                                Repeater::make('discord_servers')
                                    ->label(__('Discord servers'))
                                    ->helperText(__('Listed in the Discord window. Invite links start with https://.'))
                                    ->schema([
                                        TextInput::make('label')->label(__('Name'))->required()->maxLength(40),
                                        TextInput::make('url')->label(__('Invite link'))->required()->url()->startsWith(['https://'])->maxLength(200),
                                    ])
                                    ->columns(2)->defaultItems(0)->maxItems(6)->reorderable(),
                                Toggle::make('show_quests')->label(__('Show Quests in the progression menu')),
                                Toggle::make('daily_tasks')->label(__('Show Daily tasks in the progression menu')),
                                Toggle::make('collectibles')->label(__('Turn on the Collectibles hub')),
                                TextInput::make('loading_logo')
                                    ->label(__('Loading screen logo'))
                                    ->helperText(__('A full image address. Leave empty for the Lucado logo.'))
                                    ->url()->maxLength(300),
                            ]),
                    ]),
                    Tab::make(__('Chat'))->schema([
                        Section::make(__('Translation'))->schema([
                            TextInput::make('translation_key')
                                ->label(__('Google Cloud Translation API key'))
                                ->helperText(__('Lets players translate chat. Leave empty to turn translation off.'))
                                ->password()->revealable()->maxLength(200),
                        ]),
                        Section::make(__('Mentions'))->columns(2)->schema([
                            Select::make('mentions_enabled')->label(__('Mentions'))->options(['1' => __('On'), '0' => __('Off')])->required(),
                            TextInput::make('mentions_max_targets')->label(__('Most people one message can mention'))->integer()->minValue(1)->maxValue(500)->required(),
                            TextInput::make('mentions_cooldown')->label(__('Wait between mentions (ms)'))->integer()->minValue(0)->maxValue(600000)->required(),
                            TextInput::make('mentions_store_limit')->label(__('Mentions kept in each player\'s inbox'))->integer()->minValue(1)->maxValue(200)->required(),
                            TextInput::make('mentions_room_cooldown')->label(__('Wait between @room, @friends and @everyone (ms)'))->integer()->minValue(0)->maxValue(600000)->required(),
                        ]),
                        Section::make(__('Soundboard'))->columns(2)->schema([
                            Select::make('soundboard_rooms_default')
                                ->label(__('Soundboard in rooms'))
                                ->helperText(__('For rooms whose owner has not chosen. Owners can still turn it on or off in room settings.'))
                                ->options(['1' => __('On'), '0' => __('Off')])->required(),
                            TextInput::make('soundboard_cooldown')->label(__('Seconds between sounds for one player'))->integer()->minValue(0)->maxValue(600)->required(),
                        ]),
                    ]),
                    Tab::make(__('Rewards'))->schema([
                        Section::make(__('Fortune wheel'))->columns(3)->schema([
                            TextInput::make('wheel_free_spins')->label(__('Free spins a day'))->integer()->minValue(0)->maxValue(50)->required(),
                            TextInput::make('wheel_spin_cost')->label(__('Price of an extra spin'))->integer()->minValue(0)->maxValue(1000000)->required(),
                            Select::make('wheel_spin_cost_type')->label(__('Paid in'))->options(self::currencies())->required(),
                        ]),
                        Section::make(__('Battle Pass'))->columns(2)->schema([
                            TextInput::make('battlepass_xp_login')->label(__('XP for each day a player logs in'))->integer()->minValue(0)->maxValue(100000)->required(),
                            TextInput::make('battlepass_xp_hour')->label(__('XP for each hour online'))->integer()->minValue(0)->maxValue(100000)->required(),
                        ]),
                        Section::make(__('Badge leaderboard'))->columns(2)->schema([
                            TextInput::make('leaderboard_entries')->label(__('Players on each board'))->integer()->minValue(10)->maxValue(500)->required(),
                            TextInput::make('leaderboard_cache')->label(__('Seconds before it is built again'))->integer()->minValue(30)->maxValue(86400)->required(),
                        ]),
                    ]),
                    Tab::make(__('Players'))->schema([
                        Section::make(__('Guest visits'))
                            ->description(__('Visitors can enter the hotel with one click and no sign-up. The guest is deleted when the visit ends, unless the visitor makes it a real account first.'))
                            ->columns(2)
                            ->schema([
                                Select::make('guest_enabled')->label(__('Guest visits'))->options(['1' => __('On'), '0' => __('Off')])->required(),
                                TextInput::make('guest_hours')->label(__('Hours a visit lasts'))->integer()->minValue(1)->maxValue(24)->required(),
                                TextInput::make('guest_max_active')->label(__('Most guests in the hotel at once'))->integer()->minValue(1)->maxValue(10000)->required(),
                                TextInput::make('guest_per_ip_daily')->label(__('Visits one IP address can start a day'))->integer()->minValue(1)->maxValue(100)->required(),
                            ]),
                        Section::make(__('Custom badges'))->columns(3)->schema([
                            TextInput::make('custom_badges_max')->label(__('Badges per player'))->integer()->minValue(0)->maxValue(100)->required(),
                            TextInput::make('custom_badges_price')->label(__('Price of a new badge'))->integer()->minValue(0)->maxValue(1000000)->required(),
                            Select::make('custom_badges_currency')->label(__('Paid in'))->options(self::currencies())->required(),
                            TextInput::make('custom_badges_max_bytes')->label(__('Largest image (bytes)'))->integer()->minValue(1000)->maxValue(200000)->required(),
                        ]),
                        Section::make(__('Prefixes'))->columns(3)->schema([
                            TextInput::make('prefix_max_length')->label(__('Most characters'))->integer()->minValue(1)->maxValue(30)->required(),
                            TextInput::make('prefix_max_owned')->label(__('Most prefixes a player can own'))->integer()->minValue(1)->maxValue(500)->required(),
                            TextInput::make('prefix_price_credits')->label(__('Price in credits'))->integer()->minValue(0)->maxValue(1000000)->required(),
                            TextInput::make('prefix_price_points')->label(__('Price in another currency'))->integer()->minValue(0)->maxValue(1000000)->required(),
                            Select::make('prefix_price_points_type')->label(__('That currency'))->options([0 => __('Duckets'), 5 => __('Diamonds')])->required(),
                            TextInput::make('prefix_font_price_credits')->label(__('Font price in credits'))->integer()->minValue(0)->maxValue(1000000)->required(),
                            TextInput::make('prefix_font_price_points')->label(__('Font price in another currency'))->integer()->minValue(0)->maxValue(1000000)->required(),
                            Select::make('prefix_font_price_points_type')->label(__('That currency'))->options([0 => __('Duckets'), 5 => __('Diamonds')])->required(),
                            Textarea::make('prefix_blacklist')
                                ->label(__('Words a prefix cannot contain'))
                                ->helperText(__('Split them with ;. The word filter applies too.'))
                                ->rows(2)->maxLength(2000)->columnSpanFull(),
                        ]),
                    ]),
                    Tab::make(__('Hotel'))->schema([
                        Section::make(__('Hotel'))->schema([
                            Select::make('timezone')->label(__('Time zone for day cycles and daily resets'))->options(fn (): array => array_combine(timezone_identifiers_list(), timezone_identifiers_list()))->searchable()->required(),
                            TextInput::make('gram_photo_url')
                                ->label(__('Gram photo address'))
                                ->helperText(__('What goes before /camera/<id>.png. Leave empty to use the hotel\'s own address.'))
                                ->url()->maxLength(300),
                        ]),
                    ]),
                ]),
            ]);
    }

    public function save(): void
    {
        $form = $this->getSchema('form') ?? throw new LogicException('The Olympus settings form is unavailable.');
        $data = $form->getState();
        $settings = app(Settings::class);

        $settings->saveServer($data);
        $clientSaved = $settings->saveClient($data);

        try {
            app(HotelControl::class)->reload('server_settings');
            $reloaded = true;
        } catch (RconConnectionException) {
            $reloaded = false;
        }

        Notification::make()
            ->success()
            ->title(__('Olympus settings saved'))
            ->body(match (true) {
                ! $reloaded => __('The game server is offline, so it uses the new settings when it starts.'),
                ! $clientSaved => __('Client settings could not be saved on this hotel.'),
                default => __('The game server uses them now. Players get client changes when they reload.'),
            })
            ->send();
    }
}
