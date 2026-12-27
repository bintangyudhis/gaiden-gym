<?php

namespace App\Filament\Resources\Coupons\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(40)
                ->unique(ignoreRecord: true)
                ->helperText('Contoh: MERDEKA20. Huruf besar semua.'),
            TextInput::make('name')->label('Nama promo')->required()->maxLength(100),
            TextInput::make('discount_percent')->label('Diskon persen')->required()
                ->numeric()->minValue(1)->maxValue(100),
            DatePicker::make('valid_from')->label('Berlaku mulai'),
            DatePicker::make('valid_until')->label('Berlaku sampai')->afterOrEqual('valid_from'),
            TextInput::make('max_uses')->label('Kuota pemakaian')->numeric()->minValue(1)
                ->helperText('Kosongkan bila tanpa batas.'),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }
}
