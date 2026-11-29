<?php

namespace App\Policies;

class CampaignCalendarPolicy extends HousekeepingPolicy
{
    protected function permission(): string
    {
        return 'manage_hotel';
    }
}
