<?php

use App\Models\User;
use App\Models\User\WebsiteDiscordAccount;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    installHotel();
    config(['services.arcade.url' => 'https://arcade.test']);
});

const ARCADE_CODE = 'abcdefghijklmnopqrstuvwxyz012345';

function fakeArcade(array $who = [], int $status = 200): void
{
    Http::fake([
        'arcade.test/activity/api/hotel-who*' => Http::response(['id' => '111122223333444455', 'name' => 'Jacob', 'username' => 'jacob', 'avatar' => 'abc123', ...$who], $status),
    ]);
}

test('a linked Discord account gets a ticket for its own player', function () {
    $user = User::factory()->create();
    WebsiteDiscordAccount::factory()->create(['user_id' => $user->id, 'discord_id' => '111122223333444455']);
    fakeArcade();

    $this->postJson(route('api.arcade-ticket'), ['code' => ARCADE_CODE])
        ->assertOk()
        ->assertJson(['username' => $user->username, 'created' => false])
        ->assertJsonStructure(['sso']);

    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://arcade.test/activity/api/hotel-who') && $request['code'] === ARCADE_CODE);
});

test('a new Discord account gets a player made for it and linked', function () {
    fakeArcade(['name' => 'Ünïcode Name!']);

    $this->postJson(route('api.arcade-ticket'), ['code' => ARCADE_CODE])
        ->assertOk()
        ->assertJson(['created' => true]);

    $account = WebsiteDiscordAccount::query()->where('discord_id', '111122223333444455')->firstOrFail();
    expect($account->user->username)->toStartWith('UnicodeName');
});

test('a code the Arcade does not know is refused', function () {
    fakeArcade([], 404);

    $this->postJson(route('api.arcade-ticket'), ['code' => ARCADE_CODE])->assertForbidden();
    expect(WebsiteDiscordAccount::query()->count())->toBe(0);
});

test('a malformed code never reaches the Arcade', function () {
    fakeArcade();

    $this->postJson(route('api.arcade-ticket'), ['code' => 'short'])->assertForbidden();
    Http::assertNothingSent();
});
