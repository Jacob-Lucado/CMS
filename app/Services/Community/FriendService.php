<?php

namespace App\Services\Community;

use App\Contracts\Rcon;
use App\Exceptions\FriendException;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Friends on the website, kept in step with the in-game friend list. Changes go through the game server so a player
 * who is online sees them at once; with the game server down, a change between two offline players is stored directly.
 */
class FriendService
{
    public const FRIEND_LIMIT = 300;

    public function __construct(private readonly Rcon $rcon) {}

    /** @return Collection<int, User> */
    public function friends(User $user): Collection
    {
        $ids = DB::table('messenger_friendships')->where('user_one_id', $user->id)->pluck('user_two_id');

        return User::query()->whereKey($ids)->orderByDesc('online')->orderByDesc('last_online')->get(['id', 'username', 'look', 'motto', 'online', 'last_online']);
    }

    /** @return Collection<int, User> */
    public function incoming(User $user): Collection
    {
        return User::query()->whereKey(DB::table('messenger_requests')->where('to_id', $user->id)->pluck('from_id'))->orderBy('username')->get(['id', 'username', 'look', 'motto', 'online']);
    }

    /** @return Collection<int, User> */
    public function outgoing(User $user): Collection
    {
        return User::query()->whereKey(DB::table('messenger_requests')->where('from_id', $user->id)->pluck('to_id'))->orderBy('username')->get(['id', 'username', 'look', 'motto', 'online']);
    }

    public function incomingCount(User $user): int
    {
        return DB::table('messenger_requests')->where('to_id', $user->id)->count();
    }

    public function areFriends(User $user, int $otherId): bool
    {
        return DB::table('messenger_friendships')->where('user_one_id', $user->id)->where('user_two_id', $otherId)->exists();
    }

    /** @throws FriendException */
    public function request(User $user, string $username): User
    {
        $target = User::query()->where('username', trim($username))->first();

        if ($target === null) {
            throw new FriendException(__('Nobody here goes by that name.'));
        }
        if ($target->id === $user->id) {
            throw new FriendException(__('You cannot add yourself.'));
        }
        if ($this->areFriends($user, $target->id)) {
            throw new FriendException(__('You are already friends with :name.', ['name' => $target->username]));
        }
        if ((bool) DB::table('users_settings')->where('user_id', $target->id)->value('block_newfriends')) {
            throw new FriendException(__(':name is not taking friend requests.', ['name' => $target->username]));
        }

        $this->change('request', $user, $target->id, function () use ($user, $target): void {
            if (DB::table('messenger_requests')->where('from_id', $target->id)->where('to_id', $user->id)->exists()) {
                $this->acceptStored($user, $target->id);

                return;
            }

            DB::table('messenger_requests')->insertOrIgnore(['from_id' => $user->id, 'to_id' => $target->id]);
        });

        return $target;
    }

    /** @throws FriendException */
    public function accept(User $user, int $fromId): void
    {
        $this->change('accept', $user, $fromId, fn () => $this->acceptStored($user, $fromId));
    }

    /** @throws FriendException */
    public function decline(User $user, int $fromId): void
    {
        $this->change('decline', $user, $fromId, fn () => DB::table('messenger_requests')->where('from_id', $fromId)->where('to_id', $user->id)->delete());
    }

    /** @throws FriendException */
    public function remove(User $user, int $friendId): void
    {
        $this->change('remove', $user, $friendId, fn () => DB::table('messenger_friendships')
            ->where(fn ($query) => $query->where('user_one_id', $user->id)->where('user_two_id', $friendId))
            ->orWhere(fn ($query) => $query->where('user_one_id', $friendId)->where('user_two_id', $user->id))
            ->delete());
    }

    /** @throws FriendException */
    private function acceptStored(User $user, int $fromId): void
    {
        DB::transaction(function () use ($user, $fromId): void {
            if (DB::table('messenger_requests')->where('from_id', $fromId)->where('to_id', $user->id)->delete() === 0) {
                throw new FriendException(__('That friend request is gone.'));
            }

            foreach ([$user->id, $fromId] as $id) {
                if (DB::table('messenger_friendships')->where('user_one_id', $id)->count() >= self::FRIEND_LIMIT) {
                    throw new FriendException(__('One of you has a full friend list.'));
                }
            }

            foreach ([[$user->id, $fromId], [$fromId, $user->id]] as [$one, $two]) {
                if (! DB::table('messenger_friendships')->where('user_one_id', $one)->where('user_two_id', $two)->exists()) {
                    DB::table('messenger_friendships')->insert(['user_one_id' => $one, 'user_two_id' => $two]);
                }
            }
        });
    }

    /** @throws FriendException */
    private function change(string $action, User $user, int $otherId, callable $stored): void
    {
        $connected = false;

        try {
            $connected = $this->rcon->isConnected();
        } catch (Throwable) {
        }

        if ($connected) {
            $response = $this->rcon->sendCommand('web_friend', ['parameter_0' => $action, 'parameter_1' => $user->id, 'parameter_2' => $otherId]);

            if (! $response->successful()) {
                throw new FriendException(match (true) {
                    str_contains($response->message, 'friend_limit') => __('One of you has a full friend list.'),
                    str_contains($response->message, 'already_requested') => __('You already sent a request.'),
                    str_contains($response->message, 'no_request') => __('That friend request is gone.'),
                    str_contains($response->message, 'not_friends') => __('You are not friends.'),
                    default => __('That did not work. Please try again.'),
                });
            }

            return;
        }

        // An online player's friend list lives in the game server, which would not see a change made underneath it.
        if (User::query()->whereKey([$user->id, $otherId])->where('online', true)->exists()) {
            throw new FriendException(__('The hotel is busy right now. Please do this in game or try again soon.'));
        }

        $stored();
    }
}
