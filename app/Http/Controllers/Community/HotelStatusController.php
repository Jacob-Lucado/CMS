<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\HotelRoom;
use App\Models\User;
use App\Services\User\UserApiService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use stdClass;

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
            'history' => Cache::remember('hotel_status_history', now()->addMinutes(2), fn (): array => $this->history()),
        ]);
    }

    /** @return array{day: list<array{t: string, v: int}>, week: list<array{t: string, v: int}>, peakToday: ?array{v: int, t: string}, peakEver: ?array{v: int, t: string}} */
    private function history(): array
    {
        if (! Schema::hasTable('website_online_samples')) {
            return ['day' => [], 'week' => [], 'peakToday' => null, 'peakEver' => null];
        }

        $samples = DB::table('website_online_samples');
        $point = fn (stdClass $row): array => ['t' => Carbon::parse($row->sampled_at)->toIso8601String(), 'v' => (int) $row->online];

        $day = (clone $samples)->where('sampled_at', '>=', now()->subDay())->orderBy('sampled_at')->get(['sampled_at', 'online'])->map($point)->all();

        // A week is shown hour by hour, each hour at its busiest.
        $week = (clone $samples)->where('sampled_at', '>=', now()->subDays(7))->orderBy('sampled_at')->get(['sampled_at', 'online'])
            ->groupBy(fn (stdClass $row): string => Carbon::parse($row->sampled_at)->format('Y-m-d H:00:00'))
            ->map(fn ($rows, string $hour): array => ['t' => Carbon::parse($hour)->toIso8601String(), 'v' => (int) $rows->max('online')])
            ->all();

        $peak = fn ($query): ?array => ($row = $query->orderByDesc('online')->orderBy('sampled_at')->first(['sampled_at', 'online'])) && $row->online > 0
            ? ['v' => (int) $row->online, 't' => Carbon::parse($row->sampled_at)->toIso8601String()]
            : null;

        return [
            'day' => array_values($day),
            'week' => array_values($week),
            'peakToday' => $peak((clone $samples)->where('sampled_at', '>=', now()->startOfDay())),
            'peakEver' => $peak(clone $samples),
        ];
    }
}
