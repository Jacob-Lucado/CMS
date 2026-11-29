<?php

use App\Filament\Resources\Hotel\Calendars\Pages\ManageCalendars;
use App\Models\CampaignCalendar;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    installHotel();
    seedPlusRoles();
});

function runningCalendar(int $daysAgo = 3): int
{
    $id = (int) DB::table('campaign_calendars')->insertGetId([
        'name' => 'Winter', 'image' => '', 'starts_at' => now('UTC')->subDays($daysAgo)->subHour(), 'days' => 10, 'enabled' => true, 'lock_expired' => true,
    ]);
    DB::table('campaign_calendar_rewards')->insert(['campaign_id' => $id, 'product_name' => 'credits_50', 'credits' => 50]);

    return $id;
}

test('the calendar shows opened, open, missed and locked doors', function () {
    $calendar = runningCalendar(5);
    $player = User::factory()->create();
    $reward = DB::table('campaign_calendar_rewards')->value('id');
    DB::table('user_calendar_claims')->insert(['user_id' => $player->id, 'campaign_id' => $calendar, 'day' => 4, 'reward_id' => $reward, 'claimed_at' => now()]);

    $response = $this->actingAs($player)->get(route('calendar.index'))->assertOk()->assertSee('Winter')->assertSee('50 credits');

    expect(substr_count($response->getContent(), route('calendar.open', 5)))->toBe(1)
        ->and(substr_count($response->getContent(), route('calendar.open', 3)))->toBe(1)
        ->and($response->getContent())->not->toContain(route('calendar.open', 2))
        ->and($response->getContent())->not->toContain(route('calendar.open', 6))
        ->and($response->getContent())->toContain('Missed');
});

test('the calendar page says so when nothing is running', function () {
    $this->actingAs(User::factory()->create())->get(route('calendar.index'))->assertOk()->assertSee('There is no calendar running right now.');
});

test('opening a door without the game server asks to try again', function () {
    runningCalendar();

    $this->actingAs(User::factory()->create())->post(route('calendar.open', 3))->assertSessionHasErrors('calendar');
});

test('staff set up a calendar with prizes in housekeeping', function () {
    grantHousekeepingPermission('can_access_housekeeping', 7);
    grantHousekeepingPermission('manage_hotel', 7);
    Filament::setCurrentPanel(Filament::getPanel('housekeeping'));
    $this->actingAs(User::factory()->create(['rank' => 7]));

    Livewire::test(ManageCalendars::class)->callAction(CreateAction::class, [
        'name' => 'Advent', 'image' => '', 'starts_at' => '2026-12-01 00:00', 'days' => 24, 'enabled' => true, 'lock_expired' => true, 'hc_duckets_multiplier' => 2,
        'rewards' => [['product_name' => 'credits_100', 'custom_image' => '', 'credits' => 100, 'duckets' => 0, 'diamonds' => 0, 'hc_days' => 0, 'badge' => '', 'item_id' => 0]],
    ])->assertHasNoActionErrors();

    expect(CampaignCalendar::query()->sole()->rewards()->sole()->credits)->toBe(100);
});
