<?php

namespace App\Filament\Resources\ClassBookings\Pages;

use App\Filament\Resources\ClassBookings\ClassBookingResource;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\CreateRecord;

class CreateClassBooking extends CreateRecord
{
    protected static string $resource = ClassBookingResource::class;


}
