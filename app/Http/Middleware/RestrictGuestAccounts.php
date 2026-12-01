<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\GuestAccounts;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * A guest may look around the site and play in the hotel. Anything that changes something, and the pages that only
 * make sense for a member, send it to the page that turns it into one. A guest whose visit is over is signed out.
 */
class RestrictGuestAccounts
{
    /** What a guest may still send that changes something. */
    private const ALLOWED_CHANGES = ['logout', 'guest.claim.store', 'guest.store'];

    /** Pages that need a member. Names ending in * cover every route that starts that way. */
    private const MEMBER_PAGES = [
        'settings.*', 'shop.*', 'paypal.*', 'square.*', 'help-center.ticket.*', 'staff-applications.show', 'team-applications.show',
        'discord.*', 'draw-badge', 'logo-generator.*', 'me.balance', 'home.inventory',
    ];

    public function __construct(private readonly GuestAccounts $guests) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user instanceof User || ($expiresAt = $this->guests->expiresAt($user)) === null) {
            return $next($request);
        }

        $route = (string) $request->route()?->getName();

        if ($expiresAt->isPast()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('welcome')->with('message', __('Your guest visit is over. Create a free account to keep playing.'));
        }

        $changes = ! $request->isMethodSafe();

        if (($changes && ! in_array($route, self::ALLOWED_CHANGES, true)) || (! $changes && Str::is(self::MEMBER_PAGES, $route))) {
            $message = __('Create your free account to do that. Everything you did as a guest comes with you.');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            return to_route('guest.claim')->with('message', $message);
        }

        return $next($request);
    }
}
