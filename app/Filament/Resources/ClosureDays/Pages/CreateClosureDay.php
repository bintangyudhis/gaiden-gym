<?php

namespace App\Filament\Resources\ClosureDays\Pages;

use App\Filament\Resources\ClosureDays\ClosureDayResource;
use App\Services\ClosureService;
use Filament\Resources\Pages\CreateRecord;

class CreateClosureDay extends CreateRecord
{
    protected static string $resource = ClosureDayResource::class;

    protected function afterCreate(): void
    {
        // Hari libur dari panel sama akibatnya dengan dari terminal:
        // booking dan sesi PT tanggal itu dibatalkan dan member dikabari.
        app(ClosureService::class)->close(
            $this->record->closed_on->toDateString(),
            $this->record->name,
            $this->record->note,
        );
    }
}
