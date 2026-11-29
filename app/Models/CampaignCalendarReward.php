<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One prize a calendar door can give. Each door picks one of its calendar's prizes at random. */
class CampaignCalendarReward extends Model
{
    public $timestamps = false;

    protected $table = 'campaign_calendar_rewards';

    protected $guarded = ['id'];
}
