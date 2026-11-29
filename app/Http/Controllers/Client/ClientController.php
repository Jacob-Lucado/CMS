<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\Client\ClientLaunchService;
use App\Support\AuthenticatedUser;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    /**
     * Serve a game client. The route supplies which one via a default for the
     * "client" parameter (client.nitro or client.flash).
     */
    public function __invoke(Request $request, string $client): View
    {
        $user = AuthenticatedUser::from($request);

        $launcher = app(ClientLaunchService::class);
        $ipAddress = $request->ip() ?: 'unknown';

        if ($client === 'flash') {
            return view('client.flash', ['sso' => $launcher->ticket($user, $ipAddress)]);
        }

        $launch = $launcher->nitro($user, $ipAddress);
        abort_if($launch === null, 503, 'The game client is not configured correctly.');

        $room = (string) $request->query('room', '');

        return view('client.nitro', [
            'sso' => $launch['sso'],
            'nitroUrl' => $launch['url'],
            'room' => ctype_digit($room) && (int) $room > 0 ? (int) $room : null,
        ]);
    }
}
