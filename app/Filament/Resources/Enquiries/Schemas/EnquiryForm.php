<?php

namespace App\Filament\Resources\Enquiries\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EnquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                TextInput::make('name')->label('Nama')->required()->maxLength(100),
                TextInput::make('phone')->label('Telepon / WhatsApp')->required()->maxLength(30),
                TextInput::make('email')->label('Email')->email()->maxLength(150),
                Select::make('membership_package_id')->label('Paket diminati')->relationship('membershipPackage', 'name')->nullable(),
                Textarea::make('message')->label('Pesan')->rows(3),
                Select::make('status')->label('Status')->options(['new' => 'Baru', 'followed_up' => 'Sudah dihubungi', 'converted' => 'Jadi member', 'closed' => 'Ditutup'])->required()->default('new'),
        ]);
    }
}
