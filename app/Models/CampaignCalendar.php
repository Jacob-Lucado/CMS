<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The hotel's campaign calendar (PlusEMU). The current one is the enabled calendar that has started and not yet ended.
 *
 * @property int $id
 * @property string $name
 * @property string $starts_at
 * @property int $days
 * @property bool $enabled
 * @property bool $lock_expired
 */
class CampaignCalendar extends Model
{
    public $timestamps = false;

    protected $table = 'campaign_calendars';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'lock_expired' => 'boolean', 'starts_at' => 'datetime', 'hc_duckets_multiplier' => 'float'];
    }

    /** @return HasMany<CampaignCalendarReward, $this> */
    public function rewards(): HasMany
    {
        return $this->hasMany(CampaignCalendarReward::class, 'campaign_id');
    }
}
