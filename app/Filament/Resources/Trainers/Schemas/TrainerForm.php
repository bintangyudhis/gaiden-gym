<?php

namespace App\Filament\Resources\Trainers\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TrainerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                TextInput::make('name')->label('Nama')->required()->maxLength(100),
                TextInput::make('specialty')->label('Spesialisasi')->maxLength(100),
                TextInput::make('phone')->label('Telepon')->maxLength(30),
                TextInput::make('email')->label('Email')->email()->maxLength(150),
                Textarea::make('bio')->label('Bio singkat')->rows(3),
                Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }
}
