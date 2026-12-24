<?php

namespace App\Filament\Resources\PersonalTrainingSessions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PersonalTrainingSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('member_id')->label('Member')->relationship('member', 'name')->required()->searchable(),
            Select::make('trainer_id')->label('Trainer')->relationship('trainer', 'name')->required()->searchable(),
            DateTimePicker::make('scheduled_at')->label('Waktu sesi')->required()->seconds(false),
            TextInput::make('duration_minutes')->label('Durasi')->required()->numeric()->minValue(15)->maxValue(180)->suffix('menit')->default(60),
            Select::make('status')->label('Status')->options([
                'scheduled' => 'Terjadwal',
                'completed' => 'Selesai',
                'cancelled' => 'Dibatalkan',
                'no_show' => 'Tidak hadir',
            ])->required()->default('scheduled'),
            TextInput::make('focus')->label('Fokus latihan')->maxLength(120),
            TextInput::make('note')->label('Catatan')->maxLength(255),
        ]);
    }
}
