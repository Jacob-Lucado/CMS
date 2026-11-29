<?php

use App\Emulator\Contracts\BanRepository;
use App\Filament\Resources\Security\BanAppeals\Pages\ManageBanAppeals;
use App\Models\BanAppeal;
use App\Models\Social\WebsiteNotification;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    installHotel();
    seedPlusRoles();
    grantHousekeepingPermission('can_access_housekeeping', 7);
    foreach (['manage_bans', 'manage_ban_appeals'] as $permission) {
        grantHousekeepingPermission($permission, 7);
    }
    Filament::setCurrentPanel(Filament::getPanel('housekeeping'));
});

function banPlayer(User $player, string $ip = '10.0.0.5'): void
{
    $later = now('UTC')->addDays(3)->format('Y-m-d H:i:s.u');
    DB::table('bans')->insert([
        ['bantype' => 'user', 'value' => $player->username, 'reason' => 'Spam', 'expire' => $later, 'added_by' => 'staff', 'added_date' => now()],
        ['bantype' => 'ip', 'value' => $ip, 'reason' => 'Spam', 'expire' => $later, 'added_by' => 'staff', 'added_date' => now()],
    ]);
}

test('accepting an appeal lifts the ban and tells the player', function () {
    $player = User::factory()->create();
    banPlayer($player);
    $appeal = BanAppeal::query()->create(['user_id' => $player->id, 'username' => $player->username, 'message' => str_repeat('Sorry about that. ', 3), 'ip_address' => '10.0.0.5']);

    $this->actingAs(User::factory()->create(['rank' => 7]));
    Livewire::test(ManageBanAppeals::class)->callTableAction('accepted', $appeal, ['reply' => 'Be nice from now on.']);

    expect($appeal->fresh()->status)->toBe('accepted')
        ->and(app(BanRepository::class)->activeAccountBan($player))->toBeNull()
        ->and(app(BanRepository::class)->activeIpBan('10.0.0.5'))->toBeNull()
        ->and(WebsiteNotification::query()->where('user_id', $player->id)->where('type', 'ban_appeal')->exists())->toBeTrue();
});

test('a denied appeal shows the answer on the banned page', function () {
    $player = User::factory()->create();
    banPlayer($player);
    $appeal = BanAppeal::query()->create(['user_id' => $player->id, 'username' => $player->username, 'message' => str_repeat('Please unban me. ', 3), 'ip_address' => '10.0.0.5']);

    $this->actingAs(User::factory()->create(['rank' => 7]));
    Livewire::test(ManageBanAppeals::class)->callTableAction('denied', $appeal, ['reply' => 'The ban stays for three days.']);

    expect(app(BanRepository::class)->activeAccountBan($player))->not->toBeNull();

    $this->actingAs($player)->get(route('banned.show'))->assertOk()
        ->assertSee('Your last appeal was turned down.')
        ->assertSee('The ban stays for three days.');
});
