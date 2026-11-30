<?php

namespace App\Http\Controllers\Community;

use App\Contracts\Rcon;
use App\Emulator\Emulator;
use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use stdClass;
use Throwable;

class CalendarController extends Controller
{
    public function __construct()
    {
        $this->middleware(function (Request $request, Closure $next): mixed {
            abort_unless(Emulator::driver() === 'plus' && Schema::hasTable('campaign_calendars'), 404);

            return $next($request);
        });
    }

    public function index(Request $request): View
    {
        $campaign = $this->current();
        $doors = [];

        if ($campaign !== null) {
            $today = $this->currentDay($campaign);
            $claims = DB::table('user_calendar_claims as c')->leftJoin('campaign_calendar_rewards as r', 'r.id', '=', 'c.reward_id')
                ->where('c.user_id', $this->player($request)->id)->where('c.campaign_id', $campaign->id)
                ->get(['c.day', 'r.product_name', 'r.credits', 'r.duckets', 'r.diamonds', 'r.badge', 'r.custom_image'])->keyBy('day');

            for ($day = 0; $day < (int) $campaign->days; $day++) {
                $claim = $claims->get($day);
                $doors[] = [
                    'day' => $day,
                    'state' => match (true) {
                        $claim !== null => 'opened',
                        $day > $today => 'locked',
                        $campaign->lock_expired && $day < $today - 2 => 'missed',
                        default => 'open',
                    },
                    'reward' => $claim === null ? null : $this->describe($claim),
                    'date' => Carbon::parse($campaign->starts_at, 'UTC')->addDays($day),
                ];
            }
        }

        return view('community.calendar', [
            'campaign' => $campaign,
            'doors' => $doors,
            'today' => $campaign !== null ? $this->currentDay($campaign) : null,
        ]);
    }

    public function open(Request $request, Rcon $rcon, int $day): RedirectResponse
    {
        $campaign = $this->current();

        if ($campaign === null) {
            return back()->withErrors(['calendar' => __('There is no calendar running right now.')]);
        }

        try {
            $response = $rcon->sendCommand('calendar_open', ['parameter_0' => $this->player($request)->id, 'parameter_1' => $day]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['calendar' => __('The hotel is resting right now. Please try again soon.')]);
        }

        if (! $response->successful()) {
            return back()->withErrors(['calendar' => match ($response->message) {
                'door_closed' => __('That door cannot be opened.'),
                'no_calendar' => __('There is no calendar running right now.'),
                default => __('That did not work. Please try again.'),
            }]);
        }

        return back()->with('success', __('You got :reward!', ['reward' => $this->describe((object) [
            'product_name' => (string) ($response->result['product'] ?? ''),
            'credits' => (int) ($response->result['credits'] ?? 0),
            'duckets' => (int) ($response->result['duckets'] ?? 0),
            'diamonds' => (int) ($response->result['diamonds'] ?? 0),
            'badge' => (string) ($response->result['badge'] ?? ''),
        ])]));
    }

    private function current(): ?stdClass
    {
        $now = now('UTC')->format('Y-m-d H:i:s.u');

        return DB::table('campaign_calendars')->where('enabled', true)->where('starts_at', '<=', $now)
            ->whereRaw('? < DATE_ADD(starts_at, INTERVAL days DAY)', [$now])
            ->orderByDesc('starts_at')->orderByDesc('id')->first();
    }

    private function currentDay(stdClass $campaign): int
    {
        return (int) floor(Carbon::parse($campaign->starts_at, 'UTC')->diffInSeconds(now('UTC')) / 86400);
    }

    /** A reward in words. Product names written for the client, like "credits_50", read as the amounts. */
    private function describe(stdClass $reward): string
    {
        $parts = array_filter([
            $reward->credits > 0 ? (string) trans_choice(':count credit|:count credits', $reward->credits) : null,
            $reward->duckets > 0 ? (string) trans_choice(':count ducket|:count duckets', $reward->duckets) : null,
            $reward->diamonds > 0 ? (string) trans_choice(':count diamond|:count diamonds', $reward->diamonds) : null,
            ($reward->badge ?? '') !== '' ? (string) __('the :badge badge', ['badge' => $reward->badge]) : null,
        ]);

        if ($parts === [] || ! preg_match('/^[a-z0-9_%.]+$/i', (string) $reward->product_name)) {
            $parts[] = str_replace(['%credits%', '%pixels%', '%points%'], [(string) $reward->credits, (string) $reward->duckets, (string) $reward->diamonds], (string) $reward->product_name);
        }

        return implode(', ', array_filter($parts));
    }
}
