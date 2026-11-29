<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    installHotel();
    seedPlusRoles();
});

function makeGroup(User $owner, array $attributes = []): int
{
    $id = (int) DB::table('groups')->insertGetId([
        'name' => 'Lucado Club', 'desc' => 'A friendly group', 'badge' => 'b05114s06114', 'owner_id' => $owner->id,
        'created' => now(), 'forum_enabled' => true, ...$attributes,
    ]);
    DB::table('group_memberships')->insert(['group_id' => $id, 'user_id' => $owner->id, 'rank' => 2]);

    return $id;
}

test('the group list and page show the group, members and forum', function () {
    $owner = User::factory()->create(['username' => 'Owner']);
    $group = makeGroup($owner);
    $viewer = User::factory()->create();

    $this->actingAs($viewer)->get(route('groups.index'))->assertOk()->assertSee('Lucado Club')->assertSee('1 member');
    $this->actingAs($viewer)->get(route('groups.show', $group))->assertOk()->assertSee('A friendly group')->assertSee('Owner')->assertSee('Forum');
});

test('a player starts a thread and others reply, sharing the hotel numbering', function () {
    $owner = User::factory()->create();
    $group = makeGroup($owner);
    $reader = User::factory()->create();

    $this->actingAs($owner)->post(route('groups.threads.store', $group), ['title' => 'Welcome to the club', 'body' => 'Say hello to everyone here!'])
        ->assertSessionHasNoErrors();
    $thread = DB::table('group_forum_threads')->sole();

    $this->flushSession()->actingAs($reader)->post(route('groups.threads.reply', [$group, $thread->id]), ['body' => 'Hello from me as well!'])
        ->assertSessionHasNoErrors();

    $messages = DB::table('group_forum_messages')->orderBy('id')->get();
    expect($messages->pluck('id')->all())->toBe([1, 2])
        ->and($messages->pluck('message_index')->all())->toBe([0, 1])
        ->and((int) DB::table('group_forums')->where('group_id', $group)->value('message_count'))->toBe(2)
        ->and((int) DB::table('group_forum_threads')->value('message_count'))->toBe(2)
        ->and((int) DB::table('group_forum_threads')->value('last_message_id'))->toBe(2);

    $this->get(route('groups.thread', [$group, $thread->id]))->assertOk()->assertSee('Say hello to everyone here!')->assertSee('Hello from me as well!');
});

test('a player waits 30 seconds between posts', function () {
    $owner = User::factory()->create();
    $group = makeGroup($owner);

    $this->actingAs($owner)->post(route('groups.threads.store', $group), ['title' => 'First thread here', 'body' => 'The very first message.'])->assertSessionHasNoErrors();
    $this->actingAs($owner)->post(route('groups.threads.store', $group), ['title' => 'Second thread here', 'body' => 'Too soon to post this.'])->assertSessionHasErrors('forum');

    expect(DB::table('group_forum_threads')->count())->toBe(1);
});

test('member-only forums stay closed to others and locked threads refuse replies', function () {
    $owner = User::factory()->create();
    $group = makeGroup($owner);
    DB::table('group_forums')->insert(['group_id' => $group, 'read_permission' => 1, 'post_permission' => 1, 'thread_permission' => 1]);
    $thread = DB::table('group_forum_threads')->insertGetId(['group_id' => $group, 'author_id' => $owner->id, 'title' => 'Members only talk', 'created_at' => now(), 'updated_at' => now(), 'locked' => true]);
    $outsider = User::factory()->create();

    $this->actingAs($outsider)->get(route('groups.show', $group))->assertOk()->assertSee('Only members can read this forum.');
    $this->actingAs($outsider)->get(route('groups.thread', [$group, $thread]))->assertNotFound();

    $member = User::factory()->create();
    DB::table('group_memberships')->insert(['group_id' => $group, 'user_id' => $member->id, 'rank' => 0]);
    $this->flushSession()->actingAs($member)->post(route('groups.threads.reply', [$group, $thread]), ['body' => 'Can I still post here?'])->assertSessionHasErrors('forum');
});

test('moderators pin threads and hide posts', function () {
    $owner = User::factory()->create();
    $group = makeGroup($owner);
    $this->actingAs($owner)->post(route('groups.threads.store', $group), ['title' => 'A thread to pin', 'body' => 'Pin this one please.']);
    $thread = DB::table('group_forum_threads')->sole();

    $this->actingAs($owner)->post(route('groups.threads.moderate', [$group, $thread->id]), ['action' => 'pin'])->assertSessionHasNoErrors();
    $this->actingAs($owner)->post(route('groups.threads.moderate', [$group, $thread->id]), ['action' => 'hide', 'message' => 1])->assertSessionHasNoErrors();

    expect((bool) DB::table('group_forum_threads')->value('pinned'))->toBeTrue()
        ->and((int) DB::table('group_forum_messages')->value('state'))->toBe(10);

    $this->flushSession()->actingAs(User::factory()->create())->get(route('groups.thread', [$group, $thread->id]))->assertOk()
        ->assertDontSee('Pin this one please.')->assertSee('Hidden by a moderator');
    $this->flushSession()->actingAs(User::factory()->create())->post(route('groups.threads.moderate', [$group, $thread->id]), ['action' => 'unpin'])->assertSessionHasErrors('forum');
});
