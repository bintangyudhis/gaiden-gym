<?php

namespace App\Filament\Resources\MembershipPackages\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MembershipPackageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                TextInput::make('name')->label('Nama paket')->required()->maxLength(100),
                Textarea::make('description')->label('Deskripsi')->rows(3),
                TextInput::make('duration_days')->label('Durasi (hari)')->required()->numeric()->minValue(1),
                TextInput::make('price')->label('Harga')->required()->numeric()->minValue(0)->prefix('Rp'),
                Toggle::make('is_active')->label('Aktif')->default(true),
                TextInput::make('sort')->label('Urutan')->numeric()->default(0),
        ]);
    }
}
