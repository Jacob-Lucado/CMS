<?php

namespace App\Filament\Resources\Hotel\Calendars\Pages;

use App\Filament\Resources\Hotel\Calendars\CalendarResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCalendars extends ManageRecords
{
    protected static string $resource = CalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('New calendar'))];
    }
}
