<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\HotelRoom;
use App\Models\User;
use App\Services\User\UserApiService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HotelStatusController extends Controller
{
    public function __invoke(UserApiService $users): View
    {
        $stats = Cache::remember('hotel_status_totals', now()->addSeconds(60), fn () => [
            'players' => User::query()->count(),
            'rooms' => Schema::hasTable('rooms') ? HotelRoom::query()->count() : null,
            'inRooms' => Schema::hasTable('rooms') && Schema::hasColumn('rooms', 'users_now') ? (int) HotelRoom::query()->sum('users_now') : null,
        ]);

        return view('community.status', [
            'online' => $users->onlineUserCount(),
            'stats' => $stats,
        ]);
    }
}
