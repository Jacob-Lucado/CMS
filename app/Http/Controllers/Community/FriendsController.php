<?php

namespace App\Http\Controllers\Community;

use App\Emulator\Emulator;
use App\Exceptions\FriendException;
use App\Http\Controllers\Controller;
use App\Services\Community\FriendService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FriendsController extends Controller
{
    public function __construct(private readonly FriendService $friends)
    {
        $this->middleware(function (Request $request, Closure $next): mixed {
            abort_unless(Emulator::driver() === 'plus', 404);

            return $next($request);
        });
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('community.friends', [
            'friends' => $this->friends->friends($user),
            'incoming' => $this->friends->incoming($user),
            'outgoing' => $this->friends->outgoing($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['username' => ['required', 'string', 'max:50']]);

        return $this->attempt(fn () => __('Friend request sent to :name.', ['name' => $this->friends->request($request->user(), $data['username'])->username]));
    }

    public function accept(Request $request, int $user): RedirectResponse
    {
        return $this->attempt(fn () => $this->friends->accept($request->user(), $user) ?? __('You are now friends.'));
    }

    public function decline(Request $request, int $user): RedirectResponse
    {
        return $this->attempt(fn () => $this->friends->decline($request->user(), $user) ?? __('Request declined.'));
    }

    public function destroy(Request $request, int $user): RedirectResponse
    {
        return $this->attempt(fn () => $this->friends->remove($request->user(), $user) ?? __('Friend removed.'));
    }

    private function attempt(callable $action): RedirectResponse
    {
        try {
            return back()->with('success', $action());
        } catch (FriendException $exception) {
            return back()->withErrors(['friends' => $exception->getMessage()]);
        }
    }
}
