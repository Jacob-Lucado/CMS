<?php

namespace App\Filament\Resources\Hotel\TvPlaylist\Pages;

use App\Filament\Resources\Hotel\TvPlaylist\TvPlaylistResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTvPlaylist extends ManageRecords
{
    protected static string $resource = TvPlaylistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label(__('Add a video')),
        ];
    }
}
