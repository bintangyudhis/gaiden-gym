<?php

namespace App\Filament\Resources\Members\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('user_id')->label('Akun login')->relationship('user', 'name')->searchable()->nullable()->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama')->required()->maxLength(100),
                TextInput::make('email')->label('Email')->email()->maxLength(150)->unique(ignoreRecord: true),
                TextInput::make('phone')->label('Telepon / WhatsApp')->maxLength(30),
                Select::make('gender')->label('Jenis kelamin')->options(['laki-laki' => 'Laki-laki', 'perempuan' => 'Perempuan'])->nullable(),
                DatePicker::make('date_of_birth')->label('Tanggal lahir')->maxDate(now()),
                Textarea::make('address')->label('Alamat')->rows(2),
                DatePicker::make('joined_at')->label('Tanggal gabung')->required()->default(now()),
                Select::make('status')->label('Status')->options(['active' => 'Aktif', 'inactive' => 'Tidak aktif'])->required()->default('active'),
        ]);
    }
}
