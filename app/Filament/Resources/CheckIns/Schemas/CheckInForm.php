<?php

namespace App\Filament\Resources\CheckIns\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CheckInForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('member_id')->label('Member')->relationship('member', 'name')->required()->searchable(),
                DateTimePicker::make('checked_in_at')->label('Check-in')->required()->default(now()),
                DateTimePicker::make('checked_out_at')->label('Check-out'),
                Select::make('method')->label('Cara')->options(['manual' => 'Manual', 'api' => 'Aplikasi / API'])->required()->default('manual'),
        ]);
    }
}
