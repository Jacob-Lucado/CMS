<?php

use App\Models\User;
use App\Services\Auth\DiscordLogin;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    installHotel();
    setSetting('enable_caching', '0');
    config(['services.discord.client_id' => '123456789012345678', 'services.discord.client_secret' => 'secret']);
});

test('every theme offers Discord on its sign-in', function (string $theme) {
    setSetting('theme', $theme);

    $this->get(route('welcome'))->assertOk()->assertSee(route('discord.redirect'), false);
})->with(['atom', 'dusk', 'lucadoos', 'lucado', 'mercury', 'revpro']);

test('every theme offers Discord when registering', function (string $theme) {
    setSetting('theme', $theme);

    $this->get(route('register'))->assertOk()->assertSee(route('discord.redirect'), false);
})->with(['atom', 'dusk', 'lucadoos', 'lucado', 'mercury', 'revpro']);

test('every theme lets a player link and unlink Discord in account settings', function (string $theme) {
    setSetting('theme', $theme);

    $this->actingAs(User::factory()->create())->get(route('settings.account.show'))
        ->assertOk()
        ->assertSee(route('discord.redirect'), false);
})->with(['atom', 'dusk', 'lucadoos', 'lucado', 'mercury', 'revpro']);

test('the Discord sign-in adds the player to the support server only when it is set up', function () {
    $login = app(DiscordLogin::class);

    expect($login->authorizeUrl('state'))->not->toContain('guilds.join');

    config(['services.discord.bot_token' => 'bot-token', 'services.discord.guild_id' => '999888777666555444']);
    expect($login->authorizeUrl('state'))->toContain('guilds.join');

    Http::fake([
        'discord.com/api/oauth2/token' => Http::response(['access_token' => 'player-token']),
        'discord.com/api/users/@me' => Http::response(['id' => '111222333444555666', 'username' => 'jacob']),
        'discord.com/api/guilds/*' => Http::response('', 204),
    ]);

    expect($login->profile('code')['id'])->toBe('111222333444555666');

    Http::assertSent(fn ($request) => $request->method() === 'PUT'
        && $request->url() === 'https://discord.com/api/guilds/999888777666555444/members/111222333444555666'
        && $request->hasHeader('Authorization', 'Bot bot-token')
        && $request['access_token'] === 'player-token');
});
