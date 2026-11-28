<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Services\User\UserApiService;
use Illuminate\View\View;

class OnlinePlayersController extends Controller
{
    public function __invoke(UserApiService $users): View
    {
        return view('community.online', [
            'players' => $users->onlineUsers(['id', 'username', 'motto', 'look'], 120),
            'total' => $users->onlineUserCount(),
        ]);
    }
}
