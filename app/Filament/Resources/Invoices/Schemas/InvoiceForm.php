<?php

namespace App\Filament\Resources\Invoices\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                Select::make('member_id')->label('Member')->relationship('member', 'name')->required()->searchable(),
                TextInput::make('number')->label('Nomor invoice')->required()->maxLength(50)->unique(ignoreRecord: true),
                TextInput::make('amount')->label('Jumlah')->required()->numeric()->minValue(0)->prefix('Rp'),
                Select::make('status')->label('Status')->options(['unpaid' => 'Belum dibayar', 'paid' => 'Lunas', 'void' => 'Dibatalkan'])->required()->default('unpaid'),
                DatePicker::make('due_date')->label('Jatuh tempo'),
                Select::make('payment_method')->label('Metode pembayaran')->options(['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'kartu' => 'Kartu'])->nullable(),
        ]);
    }
}
