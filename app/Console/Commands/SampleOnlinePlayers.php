<?php

namespace App\Console\Commands;

use App\Emulator\Contracts\PlayerRepository;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SampleOnlinePlayers extends Command
{
    protected $signature = 'hotel:sample-online';

    protected $description = 'Record how many players are online, for the hotel status chart';

    /** Samples older than this are removed. */
    private const KEEP_DAYS = 90;

    public function handle(PlayerRepository $players): int
    {
        DB::table('website_online_samples')->insert([
            'sampled_at' => now(),
            'online' => $players->whereOnline(User::query())->count(),
        ]);

        DB::table('website_online_samples')->where('sampled_at', '<', now()->subDays(self::KEEP_DAYS))->delete();

        return self::SUCCESS;
    }
}
