<?php

namespace App\Filament\Resources\BodyMeasurements\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BodyMeasurementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('member_id')->label('Member')->relationship('member', 'name')->required()->searchable(),
            DatePicker::make('measured_on')->label('Tanggal ukur')->required()->default(now()),
            TextInput::make('weight_kg')->label('Berat badan')->required()->numeric()->minValue(20)->maxValue(400)->suffix('kg'),
            TextInput::make('height_cm')->label('Tinggi badan')->numeric()->minValue(100)->maxValue(250)->suffix('cm'),
            TextInput::make('body_fat_percent')->label('Lemak tubuh')->numeric()->minValue(1)->maxValue(70)->suffix('%'),
            TextInput::make('muscle_mass_kg')->label('Massa otot')->numeric()->minValue(5)->maxValue(150)->suffix('kg'),
            TextInput::make('waist_cm')->label('Lingkar pinggang')->numeric()->minValue(30)->maxValue(250)->suffix('cm'),
            TextInput::make('note')->label('Catatan')->maxLength(255),
        ]);
    }
}
