<?php

namespace App\Services\Auth;

use App\Emulator\Emulator;
use App\Models\User;
use App\Services\Hotel\OlympusSettings;
use App\Services\RconService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Guest visits: a throwaway player made with one click, so a visitor can try the hotel before signing up. The guest
 * lasts a few hours, is held back from what only members can do and can be turned into a real account at any time,
 * keeping everything it earned. When the visit ends the player is deleted.
 */
class GuestAccounts
{
    /** The cookie that lets the same browser come back to its guest while the visit lasts. */
    public const COOKIE = 'guest_visit';

    /** How long a guest still online past its end is given before it is deleted anyway. */
    private const ONLINE_GRACE_MINUTES = 15;

    public function __construct(
        private readonly OlympusSettings $settings,
        private readonly RegistrationMutex $mutex,
    ) {}

    /** Guest visits need the PlusEMU plugin and a hotel that lets anyone sign up. */
    public function enabled(): bool
    {
        return Emulator::driver() === 'plus'
            && $this->settings->server('guest_enabled') === '1'
            && setting('disable_registration', '0') !== '1'
            && setting('requires_beta_code') !== '1';
    }

    public function hours(): int
    {
        return max(1, min(24, (int) $this->settings->server('guest_hours')));
    }

    /** When this player's guest visit ends, or null when the player is not a guest. */
    public function expiresAt(User|int $user): ?CarbonImmutable
    {
        $expiresAt = DB::table('website_guest_accounts')->where('user_id', $user instanceof User ? $user->id : $user)->value('expires_at');

        return $expiresAt === null ? null : CarbonImmutable::createFromTimestamp((int) $expiresAt);
    }

    public function isGuest(User|int $user): bool
    {
        return $this->expiresAt($user) !== null;
    }

    /** The guest this browser already started, while its visit lasts. */
    public function resume(?string $token): ?User
    {
        if (! is_string($token) || strlen($token) !== 40) {
            return null;
        }

        $userId = DB::table('website_guest_accounts')
            ->where('resume_token', hash('sha256', $token))
            ->where('expires_at', '>', time())
            ->value('user_id');

        return $userId === null ? null : User::query()->whereKey((int) $userId)->first();
    }

    /**
     * Makes a new guest player.
     *
     * @return array{0: User, 1: string} the player and the token for the resume cookie
     */
    public function create(string $ip): array
    {
        if (! $this->enabled()) {
            throw ValidationException::withMessages(['guest' => __('Guest visits are turned off right now.')]);
        }

        $perIp = max(1, (int) $this->settings->server('guest_per_ip_daily'));

        if (RateLimiter::tooManyAttempts($this->limiterKey($ip), $perIp)) {
            throw ValidationException::withMessages(['guest' => __('You have used up your guest visits for today. Create a free account to keep playing.')]);
        }

        return $this->mutex->run(['guest-visits'], function () use ($ip): array {
            $active = DB::table('website_guest_accounts')->where('expires_at', '>', time())->count();

            if ($active >= max(1, (int) $this->settings->server('guest_max_active'))) {
                throw ValidationException::withMessages(['guest' => __('The hotel is full of guests right now. Create a free account to get in.')]);
            }

            $token = Str::random(40);
            $user = $this->createPlayer($ip);

            DB::table('website_guest_accounts')->insert([
                'user_id' => $user->id,
                'ip_address' => $ip,
                'resume_token' => hash('sha256', $token),
                'expires_at' => now()->addHours($this->hours())->getTimestamp(),
                'created_at' => time(),
            ]);

            RateLimiter::hit($this->limiterKey($ip), 86400);

            return [$user, $token];
        });
    }

    /** The guest is now a member: its visit no longer ends. */
    public function forget(User $user): void
    {
        DB::table('website_guest_accounts')->where('user_id', $user->id)->delete();
    }

    /**
     * Deletes every guest whose visit is over. A guest still in the hotel is left to the game server, which sends it
     * out, unless it is long past its end.
     *
     * @return int how many guests were deleted
     */
    public function deleteExpired(): int
    {
        $deleted = 0;
        $expired = DB::table('website_guest_accounts')->where('expires_at', '<=', time())->get(['user_id', 'expires_at']);

        foreach ($expired as $guest) {
            $user = User::query()->whereKey((int) $guest->user_id)->first();

            if ($user !== null && $user->online && CarbonImmutable::createFromTimestamp((int) $guest->expires_at)->addMinutes(self::ONLINE_GRACE_MINUTES)->isFuture()) {
                continue;
            }

            try {
                if ($user !== null && $user->online) {
                    app(RconService::class)->disconnectUser($user);
                }
            } catch (Throwable) {
                // An offline game server has no session to end.
            }

            try {
                DB::transaction(function () use ($user, $guest): void {
                    $user?->delete();
                    DB::table('website_guest_accounts')->where('user_id', $guest->user_id)->delete();
                });
                $deleted++;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $deleted;
    }

    private function createPlayer(string $ip): User
    {
        $constraints = Emulator::constraints();
        $look = mb_substr((string) (setting('start_look') ?: 'hr-100-61.hd-180-1.ch-210-66.lg-270-110.sh-305-62'), 0, $constraints->figureLength);

        return User::query()->forceCreate([
            'username' => $this->freeUsername(),
            'mail' => null,
            // Nobody signs in with it: the guest is signed in for its visit and sets a real password when it joins.
            'password' => Hash::make(Str::random(64)),
            'account_created' => time(),
            'last_login' => time(),
            'motto' => mb_substr(__('Just visiting!'), 0, $constraints->mottoLength),
            'look' => $look,
            'credits' => 0,
            'ip_register' => $ip,
            'ip_current' => $ip,
            'home_room' => (int) (setting('hotel_home_room') ?: 0),
        ]);
    }

    private function freeUsername(): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $username = 'Guest' . random_int(10000, 99999);

            if (! User::where('username', $username)->exists()) {
                return $username;
            }
        }

        throw ValidationException::withMessages(['guest' => __('Could not start a guest visit. Try again in a moment.')]);
    }

    private function limiterKey(string $ip): string
    {
        return 'guest-visit:' . $ip;
    }
}
