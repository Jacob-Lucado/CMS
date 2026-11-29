<?php

use App\Contracts\Rcon;
use App\Data\RconResponse;
use App\Models\User;
use App\Services\FakeRcon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    installHotel();
    seedPlusRoles();
});

function catalogOffer(string $interaction = 'default', int $credits = 25): int
{
    $page = DB::table('catalog_pages')->insertGetId(['caption' => 'Chairs', 'visible' => 1, 'enabled' => 1]);
    $furni = DB::table('furniture')->insertGetId(['item_name' => 'chair_' . $interaction, 'public_name' => 'Nice chair', 'type' => 's', 'sprite_id' => 1, 'interaction_type' => $interaction]);
    $offer = DB::table('catalog_offers')->insertGetId(['localization_key' => 'chair', 'cost_credits' => $credits]);
    DB::table('catalog_offer_products')->insert(['offer_id' => $offer, 'position' => 0, 'product_type' => 'furni', 'furniture_id' => $furni, 'amount' => 1]);
    DB::table('catalog_page_offers')->insert(['page_id' => $page, 'offer_id' => $offer]);

    return $offer;
}

function fakeGameServer(RconResponse ...$responses): FakeRcon
{
    $fake = (new FakeRcon(true))->respondWith(...$responses);
    app()->instance(Rcon::class, $fake);

    return $fake;
}

test('plain furni has a buy button and furni that needs linked data does not', function () {
    $offer = catalogOffer();
    $teleport = catalogOffer('teleport');
    $page = fn (int $id) => DB::table('catalog_page_offers')->where('offer_id', $id)->value('page_id');
    $player = User::factory()->create();

    $this->actingAs($player)->get(route('catalog.index', ['p' => $page($offer)]))->assertOk()->assertSee(route('catalog.buy', $offer), false);
    $this->actingAs($player)->get(route('catalog.index', ['p' => $page($teleport)]))->assertOk()->assertDontSee(route('catalog.buy', $teleport), false);
    $this->actingAs($player)->post(route('catalog.buy', $teleport), ['amount' => 1])->assertNotFound();
});

test('buying charges through the game server and delivers to the inventory', function () {
    $offer = catalogOffer(credits: 25);
    $rcon = fakeGameServer(new RconResponse(0, 'ok'), new RconResponse(0, 'ok'));

    $this->actingAs($player = User::factory()->create())->post(route('catalog.buy', $offer), ['amount' => 3])->assertSessionHasNoErrors();

    $commands = collect($rcon->calls)->where('method', 'sendCommand')->values();
    expect($commands[0]['args']['data'])->toMatchArray(['parameter_0' => $player->id, 'parameter_1' => 'credits', 'parameter_2' => 75])
        ->and($commands[1]['args']['command'])->toBe('deliver_user_furni')
        ->and($commands[1]['args']['data']['parameter_3'])->toBe(3);
});

test('a failed delivery gives the price back', function () {
    $offer = catalogOffer(credits: 25);
    $rcon = fakeGameServer(new RconResponse(0, 'ok'), new RconResponse(1, 'furniture_not_grantable'));

    $this->actingAs($player = User::factory()->create())->post(route('catalog.buy', $offer), ['amount' => 1])->assertSessionHasErrors('catalog');

    $refund = collect($rcon->calls)->firstWhere('method', 'giveCurrency');
    expect($refund['args'])->toMatchArray(['user' => $player->id, 'amount' => 25]);
});

test('a player without enough credits is turned down before anything is delivered', function () {
    $offer = catalogOffer(credits: 25);
    $rcon = fakeGameServer(new RconResponse(1, 'insufficient_balance'));

    $this->actingAs(User::factory()->create())->post(route('catalog.buy', $offer), ['amount' => 1])->assertSessionHasErrors('catalog');

    expect(collect($rcon->calls)->where('method', 'sendCommand')->pluck('args.command')->all())->toBe(['take_user_currency']);
});

test('buying waits for the game server', function () {
    $offer = catalogOffer();

    $this->actingAs(User::factory()->create())->post(route('catalog.buy', $offer), ['amount' => 1])->assertSessionHasErrors('catalog');
});
