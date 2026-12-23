<?php
namespace App\Filament\Resources\Payments\Schemas;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
class PaymentForm {
    public static function configure(Schema $schema): Schema {
        return $schema->components([
            Select::make('invoice_id')->label('Invoice')->relationship('invoice','number')->required()->searchable(),
            TextInput::make('reference')->label('Referensi')->required()->maxLength(80),
            TextInput::make('amount')->label('Jumlah')->required()->numeric()->minValue(1)->prefix('Rp'),
            Select::make('method')->label('Metode')->options(['tunai'=>'Tunai','transfer'=>'Transfer','qris'=>'QRIS','kartu'=>'Kartu','gateway'=>'Gateway'])->required(),
            Select::make('status')->label('Status')->options(['confirmed'=>'Terkonfirmasi','pending'=>'Menunggu','failed'=>'Gagal','refunded'=>'Dikembalikan'])->required(),
            TextInput::make('note')->label('Catatan')->maxLength(255),
        ]);
    }
}
