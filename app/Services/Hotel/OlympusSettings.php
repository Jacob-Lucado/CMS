<?php

namespace App\Services\Hotel;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use JsonException;

/**
 * The settings the Olympus client and its PlusEMU plugin read, in one place for housekeeping.
 *
 * Server settings live in the game server's server_settings table. Client settings live in a JSON file the hotel
 * merges into the client's ui-config on every start; saving also writes them into the live ui-config, so players
 * get them the next time they load the client.
 */
class OlympusSettings
{
    /**
     * Server settings: field name => [key in server_settings, default].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const SERVER = [
        'timezone' => ['olympus.hotel.timezone', 'America/New_York'],
        'translation_key' => ['olympus.translation.google.key', ''],
        'gram_photo_url' => ['olympus.gram.photo_url', ''],
        'custom_badges_max' => ['olympus.custombadges.max', '5'],
        'custom_badges_price' => ['olympus.custombadges.price', '0'],
        'custom_badges_currency' => ['olympus.custombadges.currency', '-1'],
        'custom_badges_max_bytes' => ['olympus.custombadges.max_bytes', '20000'],
        'soundboard_cooldown' => ['olympus.soundboard.cooldown_seconds', '5'],
        'soundboard_rooms_default' => ['olympus.soundboard.rooms_default', '1'],
        'wheel_free_spins' => ['wheel.free_spins_per_day', '1'],
        'wheel_spin_cost' => ['wheel.spin_cost', '50'],
        'wheel_spin_cost_type' => ['wheel.spin_cost_type', '5'],
        'battlepass_xp_login' => ['battlepass.xp_per_login', '50'],
        'battlepass_xp_hour' => ['battlepass.xp_per_hour', '30'],
        'mentions_enabled' => ['mentions.enabled', '1'],
        'mentions_cooldown' => ['mentions.cooldown.ms', '3000'],
        'mentions_room_cooldown' => ['mentions.room.cooldown.ms', '15000'],
        'mentions_max_targets' => ['mentions.max.targets', '50'],
        'mentions_store_limit' => ['mentions.store.limit', '50'],
        'prefix_max_length' => ['olympus.prefix.max.length', '15'],
        'prefix_max_owned' => ['olympus.prefix.max.owned', '60'],
        'prefix_price_credits' => ['olympus.prefix.price.credits', '0'],
        'prefix_price_points' => ['olympus.prefix.price.points', '500'],
        'prefix_price_points_type' => ['olympus.prefix.price.points.type', '0'],
        'prefix_font_price_credits' => ['olympus.prefix.font.price.credits', '0'],
        'prefix_font_price_points' => ['olympus.prefix.font.price.points', '250'],
        'prefix_font_price_points_type' => ['olympus.prefix.font.price.points.type', '0'],
        'prefix_blacklist' => ['olympus.prefix.blacklist', 'admin;staff;moderator;supermod;super mod;owner;founder;support'],
        'leaderboard_cache' => ['olympus.badge_leaderboard.cache_seconds', '300'],
        'leaderboard_entries' => ['olympus.badge_leaderboard.entries_per_board', '100'],
        'guest_enabled' => ['olympus.guest.enabled', '1'],
        'guest_hours' => ['olympus.guest.hours', '2'],
        'guest_max_active' => ['olympus.guest.max_active', '100'],
        'guest_per_ip_daily' => ['olympus.guest.per_ip_per_day', '3'],
    ];

    /**
     * Client settings: field name => [key in ui-config, default].
     *
     * @var array<string, array{0: string, 1: mixed}>
     */
    public const CLIENT = [
        'gif_key' => ['klipy.app.key', ''],
        'discord_servers' => ['discord.servers', []],
        'show_quests' => ['toolbar.hide.quests', true],
        'daily_tasks' => ['dailytasks.enabled', false],
        'collectibles' => ['collectibles.hub.enabled', false],
        'loading_logo' => ['loading.logo.url', ''],
    ];

    /** Fields whose client value is the opposite of what the form shows. */
    private const INVERTED = ['show_quests'];

    /** One server setting by its field name, or its default when the hotel has not saved it. */
    public function server(string $field): string
    {
        [$key, $default] = self::SERVER[$field];

        return (string) (DB::table('server_settings')->where('key', $key)->value('value') ?? $default);
    }

    /** @return array<string, mixed> */
    public function load(): array
    {
        $stored = DB::table('server_settings')->whereIn('key', array_column(self::SERVER, 0))->pluck('value', 'key');
        $data = [];

        foreach (self::SERVER as $field => [$key, $default]) {
            $data[$field] = (string) ($stored[$key] ?? $default);
        }

        $client = array_merge($this->liveClientConfig(), $this->overrides());

        foreach (self::CLIENT as $field => [$key, $default]) {
            $value = $client[$key] ?? $default;
            $data[$field] = in_array($field, self::INVERTED, true) ? ! $value : $value;
        }

        return $data;
    }

    /** @param array<string, mixed> $data */
    public function saveServer(array $data): void
    {
        foreach (self::SERVER as $field => [$key]) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            DB::table('server_settings')->updateOrInsert(['key' => $key], ['value' => trim((string) ($data[$field] ?? ''))]);
        }
    }

    /**
     * Saves the client settings to the override file and the live ui-config.
     *
     * @param  array<string, mixed>  $data
     *
     * @return bool false when no override file is set up on this hotel
     */
    public function saveClient(array $data): bool
    {
        $path = $this->overridesPath();

        if ($path === null) {
            return false;
        }

        $overrides = $this->overrides();

        foreach (self::CLIENT as $field => [$key]) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field];
            $overrides[$key] = match (true) {
                in_array($field, self::INVERTED, true) => ! $value,
                $field === 'discord_servers' => $this->discordServers($value),
                is_bool($value) => $value,
                default => trim((string) $value),
            };
        }

        if (array_key_exists('collectibles', $data)) {
            $overrides['classic.collectibles.hub.enabled'] = (bool) $data['collectibles'];
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($overrides, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");

        $live = $this->livePath();

        if ($live !== null && File::isWritable($live)) {
            File::put($live, json_encode(array_merge($this->liveClientConfig(), $overrides), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        }

        return true;
    }

    public function canSaveClient(): bool
    {
        return $this->overridesPath() !== null;
    }

    /**
     * @param  mixed  $servers  rows from the form's repeater
     *
     * @return list<array{label: string, url: string}>
     */
    private function discordServers(mixed $servers): array
    {
        return array_values(collect(is_array($servers) ? $servers : [])
            ->map(fn ($server): array => ['label' => trim((string) ($server['label'] ?? '')), 'url' => trim((string) ($server['url'] ?? ''))])
            ->filter(fn (array $server): bool => $server['label'] !== '' && str_starts_with($server['url'], 'https://'))
            ->all());
    }

    /** @return array<string, mixed> */
    private function overrides(): array
    {
        return $this->readJson($this->overridesPath());
    }

    /** @return array<string, mixed> */
    private function liveClientConfig(): array
    {
        return $this->readJson($this->livePath());
    }

    /** @return array<string, mixed> */
    private function readJson(?string $path): array
    {
        if ($path === null || ! File::exists($path)) {
            return [];
        }

        try {
            $decoded = json_decode(File::get($path), true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    private function overridesPath(): ?string
    {
        $path = config('hotel.olympus.client_overrides');

        return is_string($path) && $path !== '' ? $path : null;
    }

    private function livePath(): ?string
    {
        $path = config('hotel.olympus.client_ui_config');

        return is_string($path) && $path !== '' ? $path : null;
    }
}
