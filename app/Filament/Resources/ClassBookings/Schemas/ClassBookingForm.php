<?php

namespace App\Filament\Resources\ClassBookings\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ClassBookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('member_id')->label('Member')->relationship('member', 'name')->required()->searchable(),
                Select::make('gym_class_id')->label('Kelas')->relationship('gymClass', 'name')->required(),
                DatePicker::make('booking_date')->label('Tanggal')->required(),
                Select::make('status')->label('Status')->options(['booked' => 'Terbooking', 'cancelled' => 'Dibatalkan', 'attended' => 'Hadir'])->required()->default('booked'),
        ]);
    }
}
