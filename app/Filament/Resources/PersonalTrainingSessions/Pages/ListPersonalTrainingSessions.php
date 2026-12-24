<?php

namespace App\Filament\Resources\PersonalTrainingSessions\Pages;

use App\Filament\Resources\PersonalTrainingSessions\PersonalTrainingSessionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPersonalTrainingSessions extends ListRecords
{
    protected static string $resource = PersonalTrainingSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
