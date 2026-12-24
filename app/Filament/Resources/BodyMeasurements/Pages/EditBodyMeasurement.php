<?php

namespace App\Filament\Resources\BodyMeasurements\Pages;

use App\Filament\Resources\BodyMeasurements\BodyMeasurementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBodyMeasurement extends EditRecord
{
    protected static string $resource = BodyMeasurementResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
