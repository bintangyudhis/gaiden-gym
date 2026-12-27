<?php

namespace App\Filament\Resources\Memberships\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MembershipForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('member_id')->label('Member')->relationship('member', 'name')->required()->searchable(),
                Select::make('membership_package_id')->label('Paket')->relationship('membershipPackage', 'name')->required(),
                DatePicker::make('starts_at')->label('Mulai')->required(),
                DatePicker::make('ends_at')->label('Berakhir')->required()->afterOrEqual('starts_at'),
                Select::make('status')->label('Status')->options(['active' => 'Aktif', 'expired' => 'Berakhir', 'cancelled' => 'Dibatalkan'])->required()->default('active'),
                TextInput::make('price_paid')->label('Harga dibayar')->required()->numeric()->minValue(0)->prefix('Rp'),
        ]);
    }
}
