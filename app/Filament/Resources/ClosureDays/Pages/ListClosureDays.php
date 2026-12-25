<?php

namespace App\Filament\Resources\ClosureDays\Pages;

use App\Filament\Resources\ClosureDays\ClosureDayResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClosureDays extends ListRecords
{
    protected static string $resource = ClosureDayResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
