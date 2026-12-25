<?php

namespace App\Filament\Resources\ClosureDays\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ClosureDayForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('closed_on')->label('Tanggal tutup')->required()->unique(ignoreRecord: true)
                ->helperText('Booking kelas dan sesi personal training pada tanggal ini dibatalkan lewat perintah gym:hari-libur atau layanan ClosureService.'),
            TextInput::make('name')->label('Alasan libur')->required()->maxLength(120),
            TextInput::make('note')->label('Catatan')->maxLength(255),
        ]);
    }
}
