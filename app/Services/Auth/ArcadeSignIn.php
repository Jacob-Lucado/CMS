<?php

namespace App\Services\Auth;

use App\Actions\Fortify\CreateNewUser;
use App\Emulator\Emulator;
use App\Models\User;
use App\Models\User\WebsiteDiscordAccount;
use App\Services\Client\ClientLaunchService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Signs a player in from Game Night Arcade, the Steam Value Checker bot's Discord Activity. The Activity already knows
 * who is playing from Discord, so it hands over a one-time code and we ask the bot (at its own address, never one the
 * request names) whose code it is. A Discord account linked here gets its player; a new one gets a player made for it
 * and linked, so the next website sign-in with Discord finds it too.
 */
class ArcadeSignIn
{
    public function __construct(
        private readonly CreateNewUser $creator,
        private readonly ClientLaunchService $launcher,
    ) {}

    /**
     * The game connection comes through the bot too, so the ticket carries the address the bot asked from.
     *
     * @return array{sso: string, username: string, created: bool}|null null when the code isn't one the Arcade issued
     */
    public function ticketFor(string $code, string $ipAddress): ?array
    {
        $who = $this->whoseCode($code);

        if ($who === null) {
            return null;
        }

        $account = WebsiteDiscordAccount::query()->where('discord_id', $who['id'])->first();
        $user = $account?->user;
        $created = false;

        if ($user === null) {
            $user = $this->newPlayer($who['name']);
            $created = true;
        }

        WebsiteDiscordAccount::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            ['discord_id' => $who['id'], 'discord_username' => $who['username'], 'discord_avatar' => $who['avatar']],
        );

        return ['sso' => $this->launcher->ticket($user, $ipAddress), 'username' => (string) $user->username, 'created' => $created];
    }

    /**
     * @return array{id: string, name: string, username: string, avatar: string|null}|null
     */
    private function whoseCode(string $code): ?array
    {
        $base = rtrim((string) config('services.arcade.url'), '/');

        if ($base === '' || preg_match('/^[A-Za-z0-9_-]{20,80}$/', $code) !== 1) {
            return null;
        }

        try {
            $response = Http::timeout(6)->acceptJson()->get($base . '/activity/api/hotel-who', ['code' => $code]);
        } catch (Throwable) {
            return null;
        }

        $id = (string) $response->json('id', '');

        if (! $response->ok() || preg_match('/^\d{15,21}$/', $id) !== 1) {
            return null;
        }

        $avatar = $response->json('avatar');

        return [
            'id' => $id,
            'name' => mb_substr((string) $response->json('name', 'Player'), 0, 64),
            'username' => mb_substr((string) ($response->json('username') ?: $response->json('name', 'Player')), 0, 64),
            'avatar' => is_string($avatar) && preg_match('/^[a-f0-9_]{6,64}$/', $avatar) === 1 ? $avatar : null,
        ];
    }

    /**
     * A player named after their Discord name, as close as the hotel's name rules allow. It signs in with Discord, so
     * its password is a long random one nobody needs; the player can set their own on the website.
     */
    private function newPlayer(string $discordName): User
    {
        $limit = max(6, Emulator::constraints()->usernameLength);
        $base = Str::of(Str::ascii($discordName))->replaceMatches('/[^A-Za-z0-9_.-]+/', '')->limit($limit - 4, '')->value();
        $base = strlen($base) >= 3 && preg_match('/^guest\d*$/i', $base) !== 1 ? $base : 'Player';

        $names = [$base];
        for ($i = 0; $i < 8; $i++) {
            $names[] = substr($base, 0, $limit - 4) . random_int(100, 9999);
        }
        $names[] = 'Player' . random_int(10000, 99999);

        $lastError = null;
        foreach ($names as $name) {
            $password = Str::password(32);

            try {
                return $this->creator->createByStaff([
                    'username' => $name,
                    'mail' => sprintf('arcade-%s@users.invalid', Str::lower(Str::random(16))),
                    'password' => $password,
                    'password_confirmation' => $password, // the sign-up rules ask for it twice
                ]);
            } catch (ValidationException $e) {
                $lastError = $e;
            }
        }

        throw $lastError;
    }
}
