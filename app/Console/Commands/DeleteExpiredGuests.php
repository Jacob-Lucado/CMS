<?php

namespace App\Console\Commands;

use App\Services\Auth\GuestAccounts;
use Illuminate\Console\Command;

class DeleteExpiredGuests extends Command
{
    protected $signature = 'guests:expire';

    protected $description = 'Delete guest players whose visit is over';

    public function handle(GuestAccounts $guests): int
    {
        $deleted = $guests->deleteExpired();

        if ($deleted > 0) {
            $this->info(trans_choice('Deleted :count guest.|Deleted :count guests.', $deleted));
        }

        return self::SUCCESS;
    }
}
