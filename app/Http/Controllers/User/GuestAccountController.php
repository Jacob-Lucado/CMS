<?php

namespace App\Http\Controllers\User;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\CloudflareTurnstileRule;
use App\Rules\GoogleRecaptchaRule;
use App\Services\Auth\GuestAccounts;
use App\Services\RconService;
use App\Support\AuthenticatedUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class GuestAccountController extends Controller
{
    /** How long a claim waits for the game server to send the guest out of the hotel. */
    private const OFFLINE_WAIT_SECONDS = 6;

    public function __construct(private readonly GuestAccounts $guests) {}

    /** Starts a guest visit, or picks up the one this browser already has, and opens the hotel. */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->guests->enabled(), 404);

        $request->validate([
            'g-recaptcha-response' => [new GoogleRecaptchaRule],
            'cf-turnstile-response' => [new CloudflareTurnstileRule],
        ]);

        $ip = (string) $request->ip();
        $cookie = $request->cookie(GuestAccounts::COOKIE);
        $user = $this->guests->resume(is_string($cookie) ? $cookie : null);
        $token = null;

        if ($user === null) {
            try {
                [$user, $token] = $this->guests->create($ip);
            } catch (ValidationException $exception) {
                return to_route('welcome')->withErrors($exception->errors(), 'guest');
            }
        }

        $user->forceFill(['ip_current' => $ip, 'last_login' => time()])->save();

        Auth::login($user);
        $request->session()->regenerate();

        $response = to_route('nitro-client');

        if ($token !== null) {
            $response->withCookie(Cookie::make(GuestAccounts::COOKIE, $token, $this->guests->hours() * 60));
        }

        return $response;
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user = AuthenticatedUser::from($request);
        $expiresAt = $this->guests->expiresAt($user);

        if ($expiresAt === null) {
            return to_route('me.show');
        }

        return view('guest.claim', [
            'player' => $user,
            'expiresAt' => $expiresAt,
        ]);
    }

    /** Turns the guest into a member, keeping everything it did. */
    public function claim(Request $request, CreateNewUser $accounts): RedirectResponse
    {
        $user = AuthenticatedUser::from($request);

        if (! $this->guests->isGuest($user)) {
            return to_route('me.show');
        }

        // The game server writes a player back when it leaves, so the guest must be out of the hotel first.
        if (! $this->sendOutOfTheHotel($user)) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['registration' => __('Close the hotel window first, then try again.')]);
        }

        try {
            $user = $accounts->claimGuest($user, $request->all(), $request->ip());
        } catch (ValidationException $exception) {
            return back()->withInput($request->except('password', 'password_confirmation'))->withErrors($exception->errors());
        }

        $request->session()->regenerate();

        return to_route('nitro-client')
            ->withCookie(Cookie::forget(GuestAccounts::COOKIE))
            ->with('success', __('Welcome to the hotel, :name! Your account is saved.', ['name' => $user->username]));
    }

    private function sendOutOfTheHotel(User $user): bool
    {
        if (! $user->refresh()->online) {
            return true;
        }

        try {
            app(RconService::class)->disconnectUser($user);
        } catch (Throwable) {
            // An offline game server has nobody online.
            return true;
        }

        for ($waited = 0; $waited < self::OFFLINE_WAIT_SECONDS * 4; $waited++) {
            usleep(250_000);

            if (! $user->refresh()->online) {
                return true;
            }
        }

        return false;
    }
}
