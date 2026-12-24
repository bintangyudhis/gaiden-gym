<?php

namespace App\Filament\Resources\BodyMeasurements\Pages;

use App\Filament\Resources\BodyMeasurements\BodyMeasurementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBodyMeasurements extends ListRecords
{
    protected static string $resource = BodyMeasurementResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
