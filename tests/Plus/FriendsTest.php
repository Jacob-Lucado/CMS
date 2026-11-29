<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    installHotel();
    seedPlusRoles();
});

test('two offline players become friends through the website', function () {
    $alice = User::factory()->create(['username' => 'Alice']);
    $bob = User::factory()->create(['username' => 'Bob']);

    $this->actingAs($alice)->post(route('friends.store'), ['username' => 'Bob'])->assertSessionHasNoErrors();
    expect(DB::table('messenger_requests')->where(['from_id' => $alice->id, 'to_id' => $bob->id])->exists())->toBeTrue();

    $this->flushSession()->actingAs($bob)->get(route('friends.index'))->assertOk()->assertSee('Friend requests')->assertSee('Alice');
    $this->flushSession()->actingAs($bob)->post(route('friends.accept', $alice->id))->assertSessionHasNoErrors();

    expect(DB::table('messenger_friendships')->where(['user_one_id' => $alice->id, 'user_two_id' => $bob->id])->exists())->toBeTrue()
        ->and(DB::table('messenger_friendships')->where(['user_one_id' => $bob->id, 'user_two_id' => $alice->id])->exists())->toBeTrue()
        ->and(DB::table('messenger_requests')->count())->toBe(0);

    $this->flushSession()->actingAs($alice)->get(route('friends.index'))->assertSee('1 friend');
    $this->flushSession()->actingAs($alice)->delete(route('friends.destroy', $bob->id))->assertSessionHasNoErrors();
    expect(DB::table('messenger_friendships')->count())->toBe(0);
});

test('a request to someone who already asked you makes you friends', function () {
    $alice = User::factory()->create(['username' => 'Alice']);
    $bob = User::factory()->create(['username' => 'Bob']);
    DB::table('messenger_requests')->insert(['from_id' => $bob->id, 'to_id' => $alice->id]);

    $this->actingAs($alice)->post(route('friends.store'), ['username' => 'Bob'])->assertSessionHasNoErrors();

    expect(DB::table('messenger_friendships')->count())->toBe(2)->and(DB::table('messenger_requests')->count())->toBe(0);
});

test('friend requests are refused for blocked, unknown and self', function () {
    $alice = User::factory()->create(['username' => 'Alice']);
    $bob = User::factory()->create(['username' => 'Bob']);
    DB::table('users_settings')->updateOrInsert(['user_id' => $bob->id], ['block_newfriends' => 1]);

    $this->actingAs($alice)->post(route('friends.store'), ['username' => 'Bob'])->assertSessionHasErrors('friends');
    $this->actingAs($alice)->post(route('friends.store'), ['username' => 'Nobody'])->assertSessionHasErrors('friends');
    $this->actingAs($alice)->post(route('friends.store'), ['username' => 'Alice'])->assertSessionHasErrors('friends');

    expect(DB::table('messenger_requests')->count())->toBe(0);
});

test('a change involving an online player waits for the game server', function () {
    $alice = User::factory()->create(['username' => 'Alice']);
    User::factory()->create(['username' => 'Bob', 'online' => true]);

    $this->actingAs($alice)->post(route('friends.store'), ['username' => 'Bob'])->assertSessionHasErrors('friends');

    expect(DB::table('messenger_requests')->count())->toBe(0);
});

test('the profile menu counts friend requests', function () {
    $alice = User::factory()->create(['username' => 'Alice']);
    $bob = User::factory()->create(['username' => 'Bob']);
    DB::table('messenger_requests')->insert(['from_id' => $bob->id, 'to_id' => $alice->id]);

    $this->actingAs($alice)->get(route('friends.index'))->assertSee(route('friends.index'), false)->assertSee('>1<', false);
});
