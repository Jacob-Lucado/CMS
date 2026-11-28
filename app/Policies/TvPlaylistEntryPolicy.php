<?php

namespace App\Policies;

class TvPlaylistEntryPolicy extends HousekeepingPolicy
{
    protected function permission(): string
    {
        return 'manage_wordfilter';
    }
}
