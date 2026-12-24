<?php

namespace App\Filament\Resources\PersonalTrainingSessions\Pages;

use App\Filament\Resources\PersonalTrainingSessions\PersonalTrainingSessionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPersonalTrainingSession extends EditRecord
{
    protected static string $resource = PersonalTrainingSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
