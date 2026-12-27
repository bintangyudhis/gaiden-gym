<?php

namespace App\Filament\Resources\GymClasses\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class GymClassForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('trainer_id')->label('Trainer')->relationship('trainer', 'name')->searchable()->nullable(),
                TextInput::make('name')->label('Nama kelas')->required()->maxLength(100),
                Textarea::make('description')->label('Deskripsi')->rows(2),
                Select::make('day_of_week')->label('Hari')->options([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'])->required(),
                TimePicker::make('starts_at')->label('Jam mulai')->required()->seconds(false),
                TimePicker::make('ends_at')->label('Jam selesai')->required()->seconds(false)->after('starts_at'),
                TextInput::make('capacity')->label('Kapasitas')->required()->numeric()->minValue(1)->default(20),
                Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }
}
