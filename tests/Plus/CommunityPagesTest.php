<?php

use App\Filament\Resources\Hotel\TvPlaylist\Pages\ManageTvPlaylist;
use App\Models\Social\WebsiteNotification;
use App\Models\TvPlaylistEntry;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    Cache::flush();
    seedPlusRoles();
});

test('the pages for who is online and the hotel status open', function (string $route) {
    $this->actingAs(User::factory()->create())->get(route($route))->assertOk();
})->with(['online.index', 'status.index']);

test('a YouTube link of any usual shape gives the video id', function (string $link, ?string $id) {
    expect(TvPlaylistEntry::videoIdFrom($link))->toBe($id);
})->with([
    ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=3', 'dQw4w9WgXcQ'],
    ['https://youtu.be/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://m.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://example.com/watch?v=dQw4w9WgXcQ', null],
    ['https://www.youtube.com/watch?v=short', null],
    ['javascript:alert(1)', null],
]);

test('the TV playlist shows the videos that are turned on', function () {
    TvPlaylistEntry::query()->create(['youtube_id' => 'dQw4w9WgXcQ', 'title' => 'Shown video', 'description' => 'Added by Jacob', 'enabled' => true]);
    TvPlaylistEntry::query()->create(['youtube_id' => 'aaaaaaaaaaa', 'title' => 'Hidden video', 'description' => '', 'enabled' => false]);

    $this->actingAs(User::factory()->create())->get(route('tv.index'))->assertOk()->assertSee('Shown video')->assertDontSee('Hidden video');
});

test('a player adds a video once and it is named after the video', function () {
    Http::fake(['www.youtube.com/oembed*' => Http::response(['title' => 'A great song'])]);
    $player = User::factory()->create();

    $this->actingAs($player)->post(route('tv.store'), ['link' => 'https://youtu.be/dQw4w9WgXcQ'])->assertRedirect();
    $this->actingAs($player)->post(route('tv.store'), ['link' => 'https://youtu.be/dQw4w9WgXcQ'])->assertRedirect();

    expect(TvPlaylistEntry::query()->count())->toBe(1);
    expect(TvPlaylistEntry::query()->first())
        ->youtube_id->toBe('dQw4w9WgXcQ')
        ->title->toBe('A great song')
        ->description->toBe('Added by ' . $player->username);
});

test('a link that is not YouTube is turned down', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('tv.store'), ['link' => 'https://example.com/video'])
        ->assertSessionHasErrors('link');

    expect(TvPlaylistEntry::query()->count())->toBe(0);
});

test('guests cannot add a video', function () {
    $this->post(route('tv.store'), ['link' => 'https://youtu.be/dQw4w9WgXcQ'])->assertRedirect();

    expect(TvPlaylistEntry::query()->count())->toBe(0);
});

test('staff take a video off the playlist', function () {
    grantHousekeepingPermission('can_access_housekeeping', 7);
    grantHousekeepingPermission('manage_wordfilter', 7);
    $this->actingAs(User::factory()->create(['rank' => 7]));

    $entry = TvPlaylistEntry::query()->create(['youtube_id' => 'dQw4w9WgXcQ', 'title' => 'Remove me', 'description' => '', 'enabled' => true]);

    Livewire::test(ManageTvPlaylist::class)->callTableAction(DeleteAction::class, $entry);

    expect(TvPlaylistEntry::query()->count())->toBe(0);
});

test('the admin sees edit and delete controls, other players do not', function () {
    grantHousekeepingPermission('can_access_housekeeping', 7);
    $entry = TvPlaylistEntry::query()->create(['youtube_id' => 'dQw4w9WgXcQ', 'title' => 'Some video', 'description' => '', 'enabled' => true]);

    $this->actingAs(User::factory()->create())->get(route('tv.index'))->assertOk()->assertDontSee('Delete');
    $this->actingAs(User::factory()->create())->delete(route('tv.destroy', $entry->id));
    expect(TvPlaylistEntry::query()->count())->toBe(1);

    $admin = User::factory()->create(['rank' => 7]);
    expect($admin->isHotelAdmin())->toBeTrue();
    $this->actingAs($admin)->get(route('tv.index'))->assertOk()->assertSee('Delete')->assertSee('housekeeping/hotel/tv-playlist', false);
    $this->actingAs($admin)->delete(route('tv.destroy', $entry->id))->assertRedirect();

    expect(TvPlaylistEntry::query()->count())->toBe(0);
});

test('notifications sit in the profile menu with the unread count', function () {
    $player = User::factory()->create();
    WebsiteNotification::query()->forceCreate(['user_id' => $player->id, 'type' => 'badge', 'message' => 'Hello', 'url' => '/', 'created_at' => now()]);

    $this->actingAs($player)->get(route('tv.index'))->assertOk()->assertSee('Notifications')->assertSee('>1<', false);
});
