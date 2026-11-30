<?php

use App\Contracts\Rcon;
use App\Filament\Pages\OlympusSettings;
use App\Models\User;
use App\Models\WebsiteHousekeepingPermission;
use App\Services\FakeRcon;
use App\Services\HousekeepingPermissionsService;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function () {
    installHotel();
    seedPlusRoles();
    grantHousekeepingPermission('can_access_housekeeping', 7);
    grantHousekeepingPermission('manage_hotel', 7);
    Filament::setCurrentPanel(Filament::getPanel('housekeeping'));

    $this->folder = storage_path('framework/testing/olympus-' . uniqid());
    File::ensureDirectoryExists($this->folder);
    File::put($this->folder . '/ui-config.json', json_encode(['socket.url' => 'wss://hotel.test', 'klipy.app.key' => '']));
    config([
        'hotel.olympus.client_overrides' => $this->folder . '/overrides/ui-config.json',
        'hotel.olympus.client_ui_config' => $this->folder . '/ui-config.json',
    ]);
});

afterEach(function () {
    File::deleteDirectory($this->folder);
});

test('players without the hotel permission cannot open the page', function () {
    WebsiteHousekeepingPermission::query()->where('permission', 'manage_hotel')->update(['min_rank' => 9]);
    app(HousekeepingPermissionsService::class)->refresh();

    $this->actingAs(User::factory()->create(['rank' => 7]))->get('/housekeeping/hotel/olympus')->assertForbidden();
});

test('the page shows the plugin defaults when nothing is set yet', function () {
    $this->actingAs(User::factory()->create(['rank' => 7]));

    Livewire::test(OlympusSettings::class)
        ->assertOk()
        ->assertSchemaStateSet([
            'wheel_free_spins' => '1',
            'soundboard_rooms_default' => '1',
            'prefix_font_price_points' => '250',
            'custom_badges_max_bytes' => '20000',
            'prefix_blacklist' => 'admin;staff;moderator;supermod;super mod;owner;founder;support',
            'timezone' => 'America/New_York',
            'show_quests' => false,
            'discord_servers' => [],
        ]);
});

test('saving writes the game server settings and the client settings', function () {
    $this->actingAs(User::factory()->create(['rank' => 7]));

    Livewire::test(OlympusSettings::class)
        ->fillForm([
            'translation_key' => ' translate-key ',
            'wheel_free_spins' => '3',
            'gif_key' => 'gif-key',
            'show_quests' => true,
            'collectibles' => true,
            'discord_servers' => [
                ['label' => 'Game Junkies', 'url' => 'https://discord.gg/abc'],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(DB::table('server_settings')->where('key', 'olympus.translation.google.key')->value('value'))->toBe('translate-key')
        ->and(DB::table('server_settings')->where('key', 'wheel.free_spins_per_day')->value('value'))->toBe('3');

    $overrides = json_decode(File::get($this->folder . '/overrides/ui-config.json'), true);
    $live = json_decode(File::get($this->folder . '/ui-config.json'), true);

    expect($overrides['klipy.app.key'])->toBe('gif-key')
        ->and($overrides['toolbar.hide.quests'])->toBeFalse()
        ->and($overrides['classic.collectibles.hub.enabled'])->toBeTrue()
        ->and($overrides['discord.servers'])->toBe([['label' => 'Game Junkies', 'url' => 'https://discord.gg/abc']])
        ->and($live['klipy.app.key'])->toBe('gif-key')
        ->and($live['socket.url'])->toBe('wss://hotel.test');
});

test('saving tells a running game server to reload its settings', function () {
    $rcon = (new FakeRcon)->connected();
    app()->instance(Rcon::class, $rcon);
    $this->actingAs(User::factory()->create(['rank' => 7]));

    Livewire::test(OlympusSettings::class)->call('save')->assertNotified();

    expect(collect($rcon->calls)->where('method', 'sendCommand')->pluck('args.command')->all())->toBe(['reload_server_settings']);
});

test('a Discord server link that is not https is refused', function () {
    $this->actingAs(User::factory()->create(['rank' => 7]));

    Livewire::test(OlympusSettings::class)
        ->fillForm(['discord_servers' => [['label' => 'Bad', 'url' => 'http://discord.gg/abc']]])
        ->call('save')
        ->assertHasFormErrors();

    expect(File::exists($this->folder . '/overrides/ui-config.json'))->toBeFalse();
});

test('without a client settings file only the game server settings are saved', function () {
    config(['hotel.olympus.client_overrides' => null]);
    $this->actingAs(User::factory()->create(['rank' => 7]));

    Livewire::test(OlympusSettings::class)
        ->fillForm(['wheel_free_spins' => '2'])
        ->call('save')
        ->assertNotified();

    expect(DB::table('server_settings')->where('key', 'wheel.free_spins_per_day')->value('value'))->toBe('2')
        ->and(File::exists($this->folder . '/overrides/ui-config.json'))->toBeFalse();
});
