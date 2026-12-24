<?php

namespace App\Filament\Resources\BodyMeasurements\Tables;

use App\Models\BodyMeasurement;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BodyMeasurementsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('member.name')->label('Member')->searchable(),
            TextColumn::make('measured_on')->label('Tanggal ukur')->date()->sortable(),
            TextColumn::make('weight_kg')->label('Berat')->suffix(' kg')->sortable(),
            TextColumn::make('bmi')->label('BMI')
                ->state(fn (BodyMeasurement $record) => $record->bmi())
                ->badge()
                ->color(fn (BodyMeasurement $record) => match ($record->bmiLabel()) {
                    'Normal' => 'success',
                    'Kurus', 'Berlebih' => 'warning',
                    'Obesitas' => 'danger',
                    default => 'gray',
                }),
            TextColumn::make('body_fat_percent')->label('Lemak')->suffix('%'),
            TextColumn::make('muscle_mass_kg')->label('Otot')->suffix(' kg'),
            TextColumn::make('waist_cm')->label('Pinggang')->suffix(' cm'),
        ])->defaultSort('measured_on', 'desc');
    }
}
