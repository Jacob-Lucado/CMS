<?php

namespace App\Services\Community;

use App\Exceptions\ForumException;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Group forums on the website, sharing the hotel's forum tables and rules: who may read, post, start threads and
 * moderate, one post per 30 seconds per player, and message ids counted per group.
 */
class GroupForum
{
    public const MESSAGE_MIN = 10;

    public const MESSAGE_MAX = 4000;

    public const TITLE_MIN = 10;

    public const TITLE_MAX = 120;

    public const STATE_VISIBLE = 0;

    public const STATE_RESTORED = 1;

    public const STATE_HIDDEN = 10;

    public const STATE_HIDDEN_BY_STAFF = 20;

    /** @return object{id: int, owner_id: int, read_permission: int, post_permission: int, thread_permission: int, moderate_permission: int, message_count: int, member: bool, admin: bool}|null */
    public function forum(int $groupId, ?User $viewer): ?object
    {
        $forum = DB::table('groups as g')->leftJoin('group_forums as f', 'f.group_id', '=', 'g.id')
            ->where('g.id', $groupId)->where('g.forum_enabled', true)
            ->first(['g.id', 'g.owner_id', DB::raw('COALESCE(f.read_permission,0) AS read_permission'), DB::raw('COALESCE(f.post_permission,0) AS post_permission'),
                DB::raw('COALESCE(f.thread_permission,0) AS thread_permission'), DB::raw('COALESCE(f.moderate_permission,2) AS moderate_permission'),
                DB::raw('COALESCE(f.message_count,0) AS message_count')]);

        if ($forum === null) {
            return null;
        }

        $ranks = $viewer === null ? collect() : DB::table('group_memberships')->where('group_id', $groupId)->where('user_id', $viewer->id)->pluck('rank');
        $forum->member = $ranks->isNotEmpty();
        $forum->admin = $ranks->contains(fn ($rank) => (string) $rank !== '0');

        return $forum;
    }

    public function can(object $forum, ?User $viewer, int $permission): bool
    {
        if ($viewer === null) {
            return $permission === 0;
        }

        return $this->staff($viewer) || (int) $forum->owner_id === $viewer->id || match ($permission) {
            0 => true,
            1 => $forum->member,
            2 => $forum->admin,
            default => false,
        };
    }

    public function moderates(object $forum, ?User $viewer): bool
    {
        return $viewer !== null && $this->can($forum, $viewer, (int) $forum->moderate_permission);
    }

    public function visible(int $state, object $forum, ?User $viewer): bool
    {
        return $state < self::STATE_HIDDEN || ($viewer !== null && $this->staff($viewer)) || ($state === self::STATE_HIDDEN && $this->moderates($forum, $viewer));
    }

    /**
     * Posts a reply, or starts a thread when $threadId is null. Returns the thread id.
     *
     * @throws ForumException
     */
    public function post(User $user, int $groupId, ?int $threadId, ?string $title, string $body): int
    {
        $body = $this->filter(trim($body));
        $title = $title === null ? null : $this->filter(trim($title));

        if (mb_strlen($body) < self::MESSAGE_MIN || mb_strlen($body) > self::MESSAGE_MAX) {
            throw new ForumException(__('A message is :min to :max characters.', ['min' => self::MESSAGE_MIN, 'max' => self::MESSAGE_MAX]));
        }
        if ($threadId === null && ($title === null || mb_strlen($title) < self::TITLE_MIN || mb_strlen($title) > self::TITLE_MAX)) {
            throw new ForumException(__('A title is :min to :max characters.', ['min' => self::TITLE_MIN, 'max' => self::TITLE_MAX]));
        }

        return DB::transaction(function () use ($user, $groupId, $threadId, $title, $body): int {
            if (DB::table('groups')->where('id', $groupId)->where('forum_enabled', true)->lockForUpdate()->value('id') === null) {
                throw new ForumException(__('This group has no forum.'));
            }

            DB::table('group_forums')->insertOrIgnore(['group_id' => $groupId]);
            DB::table('group_memberships')->where('group_id', $groupId)->where('user_id', $user->id)->lockForUpdate()->get();
            $forum = $this->forum($groupId, $user);

            if (! $this->can($forum, $user, (int) $forum->read_permission) || ! $this->can($forum, $user, (int) ($threadId === null ? $forum->thread_permission : $forum->post_permission))) {
                throw new ForumException($threadId === null ? __('You cannot start threads in this forum.') : __('You cannot reply in this forum.'));
            }

            $thread = null;
            if ($threadId !== null) {
                $thread = DB::table('group_forum_threads')->where('group_id', $groupId)->where('id', $threadId)->lockForUpdate()->first();

                if ($thread === null || ! $this->visible((int) $thread->state, $forum, $user)) {
                    throw new ForumException(__('That thread is gone.'));
                }
                if ($thread->locked && ! $this->moderates($forum, $user)) {
                    throw new ForumException(__('That thread is locked.'));
                }
            }

            $now = now('UTC');
            DB::table('group_forum_post_limits')->insertOrIgnore(['user_id' => $user->id, 'posted_at' => $now->copy()->subSeconds(30)->format('Y-m-d H:i:s.u')]);
            $posted = Carbon::parse(DB::table('group_forum_post_limits')->where('user_id', $user->id)->lockForUpdate()->value('posted_at'), 'UTC');

            if ($now->lt($posted->copy()->addSeconds(30))) {
                throw new ForumException(__('Wait a few seconds before posting again.'));
            }

            $stamp = $now->format('Y-m-d H:i:s.u');

            if ($thread === null) {
                $threadId = (int) DB::table('group_forum_threads')->insertGetId([
                    'group_id' => $groupId, 'author_id' => $user->id, 'title' => $title, 'created_at' => $stamp, 'updated_at' => $stamp,
                ]);
            }

            $messageId = (int) $forum->message_count + 1;
            DB::table('group_forum_messages')->insert([
                'group_id' => $groupId, 'id' => $messageId, 'thread_id' => $threadId, 'message_index' => (int) ($thread->message_count ?? 0),
                'author_id' => $user->id, 'body' => $body, 'created_at' => $stamp,
            ]);
            DB::table('group_forums')->where('group_id', $groupId)->update(['message_count' => $messageId]);
            DB::table('group_forum_threads')->where('group_id', $groupId)->where('id', $threadId)
                ->update(['message_count' => DB::raw('message_count + 1'), 'last_message_id' => $messageId, 'updated_at' => $stamp]);
            DB::table('group_forum_post_limits')->where('user_id', $user->id)->update(['posted_at' => $stamp]);

            return $threadId;
        });
    }

    /** @throws ForumException */
    public function updateThread(User $user, int $groupId, int $threadId, bool $pinned, bool $locked): void
    {
        $forum = $this->forum($groupId, $user) ?? throw new ForumException(__('This group has no forum.'));

        if (! $this->moderates($forum, $user)) {
            throw new ForumException(__('Only moderators can do that.'));
        }

        DB::table('group_forum_threads')->where('group_id', $groupId)->where('id', $threadId)->update(['pinned' => $pinned, 'locked' => $locked]);
    }

    /** @throws ForumException */
    public function moderate(User $user, int $groupId, int $threadId, ?int $messageId, bool $hide): void
    {
        $forum = $this->forum($groupId, $user) ?? throw new ForumException(__('This group has no forum.'));
        $table = DB::table($messageId === null ? 'group_forum_threads' : 'group_forum_messages')->where('group_id', $groupId)
            ->where($messageId === null ? 'id' : 'thread_id', $threadId)
            ->when($messageId !== null, fn ($query) => $query->where('id', $messageId));
        $previous = (int) (clone $table)->value('state');
        $next = $hide ? self::STATE_HIDDEN : self::STATE_RESTORED;

        // A post hidden by hotel staff is only brought back by staff.
        if (! $this->moderates($forum, $user) || ($previous === self::STATE_HIDDEN_BY_STAFF && ! $this->staff($user))) {
            throw new ForumException(__('Only moderators can do that.'));
        }

        $table->update(['state' => $next, 'moderator_id' => $user->id, 'moderated_at' => now('UTC')->format('Y-m-d H:i:s.u')]);
    }

    public function staff(User $user): bool
    {
        return $user->isHotelAdmin();
    }

    /** The hotel's word filter, so a post reads the same on the website and in game. */
    private function filter(string $text): string
    {
        foreach (DB::table('wordfilter')->get(['word', 'replacement']) as $word) {
            if ($word->word !== '') {
                $text = (string) preg_replace('/' . preg_quote((string) $word->word, '/') . '/iu', (string) $word->replacement, $text);
            }
        }

        return $text;
    }
}
