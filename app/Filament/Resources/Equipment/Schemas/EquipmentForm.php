<?php

namespace App\Filament\Resources\Equipment\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EquipmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode alat')->required()->maxLength(30)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama alat')->required()->maxLength(120),
            TextInput::make('category')->label('Kategori')->required()->maxLength(60)->default('Umum'),
            TextInput::make('quantity')->label('Jumlah')->required()->numeric()->minValue(1)->maxValue(999)->default(1),
            Select::make('status')->label('Status')->options([
                'available' => 'Siap pakai',
                'maintenance' => 'Sedang dirawat',
                'broken' => 'Rusak',
                'retired' => 'Tidak dipakai lagi',
            ])->required()->default('available'),
            TextInput::make('location')->label('Lokasi')->maxLength(120),
            DatePicker::make('purchased_at')->label('Tanggal beli'),
            DatePicker::make('last_maintained_at')->label('Perawatan terakhir'),
            TextInput::make('maintenance_interval_days')->label('Interval perawatan')->required()->numeric()->minValue(7)->maxValue(730)->suffix('hari')->default(90),
            TextInput::make('note')->label('Catatan')->maxLength(255),
        ]);
    }
}
