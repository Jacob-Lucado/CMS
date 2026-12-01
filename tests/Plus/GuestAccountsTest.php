<?php

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use App\Services\Auth\GuestAccounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    installHotel();
    seedPlusRoles();
    setSetting('start_credits', '5000');
    RateLimiter::clear('guest-visit:127.0.0.1');
});

function serverSetting(string $key, string $value): void
{
    DB::table('server_settings')->updateOrInsert(['key' => $key], ['value' => $value]);
}

function enterAsGuest(): User
{
    test()->post(route('guest.store'))->assertRedirect(route('nitro-client'));

    return User::query()->findOrFail(DB::table('website_guest_accounts')->orderByDesc('created_at')->orderByDesc('user_id')->value('user_id'));
}

test('entering as a guest makes a guest player, signs it in and opens the hotel', function () {
    $response = $this->post(route('guest.store'));

    $response->assertRedirect(route('nitro-client'))->assertCookie(GuestAccounts::COOKIE);
    $guest = User::query()->sole();

    expect($guest->username)->toMatch('/^Guest\d{5}$/')
        ->and((int) $guest->credits)->toBe(0)
        ->and(app(GuestAccounts::class)->expiresAt($guest)?->diffInMinutes(now(), true))->toBeGreaterThan(119.0)
        ->and(auth()->id())->toBe($guest->id);
});

test('the same browser gets its guest back instead of a new one', function () {
    $first = $this->post(route('guest.store'));
    $cookie = $first->getCookie(GuestAccounts::COOKIE, false)->getValue();

    auth()->logout();
    $this->withUnencryptedCookie(GuestAccounts::COOKIE, $cookie)->post(route('guest.store'))->assertRedirect(route('nitro-client'));

    expect(User::query()->count())->toBe(1);
});

test('guest visits are refused when they are off, used up or the hotel is full', function () {
    serverSetting('olympus.guest.enabled', '0');
    $this->post(route('guest.store'))->assertNotFound();

    serverSetting('olympus.guest.enabled', '1');
    serverSetting('olympus.guest.per_ip_per_day', '1');
    enterAsGuest();
    auth()->logout();
    $this->post(route('guest.store'))->assertRedirect(route('welcome'))->assertSessionHasErrors('guest', null, 'guest');

    RateLimiter::clear('guest-visit:127.0.0.1');
    serverSetting('olympus.guest.max_active', '1');
    $this->post(route('guest.store'))->assertSessionHasErrors('guest', null, 'guest');

    expect(User::query()->count())->toBe(1);
});

test('a guest can look around but changes and member pages send it to sign up', function () {
    $guest = enterAsGuest();
    User::factory()->create(['username' => 'Bob']);

    $this->actingAs($guest)->get(route('leaderboard.index'))->assertOk();
    $this->actingAs($guest)->get(route('settings.account.show'))->assertRedirect(route('guest.claim'));
    $this->actingAs($guest)->post(route('friends.store'), ['username' => 'Bob'])->assertRedirect(route('guest.claim'));
    $this->actingAs($guest)->postJson(route('friends.store'), ['username' => 'Bob'])->assertForbidden();

    expect(DB::table('messenger_requests')->count())->toBe(0);
});

test('a guest whose visit is over is signed out', function () {
    $guest = enterAsGuest();
    DB::table('website_guest_accounts')->update(['expires_at' => now()->subMinute()->getTimestamp()]);

    $this->actingAs($guest)->get(route('leaderboard.index'))->assertRedirect(route('welcome'));

    $this->assertGuest();
});

test('claiming keeps the player and makes it a member with starting credits', function () {
    $guest = enterAsGuest();
    DB::table('users')->where('id', $guest->id)->update(['look' => 'hd-180-1.hr-100-61']);

    $this->actingAs($guest)->post(route('guest.claim.store'), [
        'username' => 'Jacob',
        'mail' => 'jacob@example.com',
        'password' => 'A-strong-password-1',
        'password_confirmation' => 'A-strong-password-1',
        'terms' => 'on',
    ])->assertRedirect(route('nitro-client'))->assertSessionHasNoErrors();

    $member = $guest->fresh();

    expect($member->username)->toBe('Jacob')
        ->and($member->mail)->toBe('jacob@example.com')
        ->and(Hash::check('A-strong-password-1', $member->password))->toBeTrue()
        ->and((int) $member->credits)->toBe(5000)
        ->and($member->look)->toBe('hd-180-1.hr-100-61')
        ->and(app(GuestAccounts::class)->isGuest($member))->toBeFalse();

    $this->actingAs($member)->get(route('guest.claim'))->assertRedirect(route('me.show'));
});

test('a claim with a taken name changes nothing', function () {
    User::factory()->create(['username' => 'Jacob']);
    $guest = enterAsGuest();

    $this->actingAs($guest)->post(route('guest.claim.store'), [
        'username' => 'Jacob',
        'mail' => 'jacob@example.com',
        'password' => 'A-strong-password-1',
        'password_confirmation' => 'A-strong-password-1',
        'terms' => 'on',
    ])->assertSessionHasErrors('username');

    expect(app(GuestAccounts::class)->isGuest($guest))->toBeTrue()->and($guest->fresh()->username)->toStartWith('Guest');
});

test('guest names are kept for guests', function () {
    expect(fn () => app(CreateNewUser::class)->createByStaff([
        'username' => 'Guest12345',
        'mail' => 'someone@example.com',
        'password' => 'A-strong-password-1',
        'password_confirmation' => 'A-strong-password-1',
    ]))->toThrow(ValidationException::class);
});

test('expired guests are deleted, but one still in the hotel gets a grace period', function () {
    $gone = enterAsGuest();
    auth()->logout();
    RateLimiter::clear('guest-visit:127.0.0.1');
    $playing = enterAsGuest();
    DB::table('website_guest_accounts')->update(['expires_at' => now()->subMinute()->getTimestamp()]);
    DB::table('users')->where('id', $playing->id)->update(['online' => 1]);

    $this->artisan('guests:expire')->assertSuccessful();

    expect(User::find($gone->id))->toBeNull()
        ->and(User::find($playing->id))->not->toBeNull()
        ->and(DB::table('website_guest_accounts')->pluck('user_id')->all())->toBe([$playing->id]);
});

test('guests do not count toward the accounts an address may register', function () {
    setSetting('max_accounts_per_ip', '1');
    enterAsGuest();
    auth()->logout();

    $member = app(CreateNewUser::class)->createWithIp([
        'username' => 'Jacob',
        'mail' => 'jacob@example.com',
        'password' => 'A-strong-password-1',
        'password_confirmation' => 'A-strong-password-1',
        'terms' => 'on',
    ], '127.0.0.1');

    expect($member->exists)->toBeTrue();
});
