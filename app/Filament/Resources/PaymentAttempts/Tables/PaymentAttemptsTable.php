<?php
namespace App\Filament\Resources\PaymentAttempts\Tables;
use App\Models\PaymentAttempt;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
class PaymentAttemptsTable {
    public static function configure(Table $table): Table {
        return $table->columns([
            TextColumn::make('order_id')->label('Order ID')->searchable(),
            TextColumn::make('invoice.number')->label('Invoice')->searchable(),
            TextColumn::make('invoice.member.name')->label('Member')->searchable(),
            TextColumn::make('amount')->label('Jumlah')->money('IDR')->sortable(),
            TextColumn::make('payment_type')->label('Cara bayar')->placeholder('Belum dipilih'),
            TextColumn::make('status')->label('Status')->badge()
                ->formatStateUsing(fn (PaymentAttempt $r)=>$r->statusLabel())
                ->color(fn (PaymentAttempt $r)=>match($r->status){'settled'=>'success','pending'=>'warning','failed'=>'danger','expired'=>'gray','cancelled'=>'gray',default=>'gray'}),
            TextColumn::make('expires_at')->label('Kedaluwarsa')->dateTime()->sortable(),
            TextColumn::make('settled_at')->label('Lunas')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('status')->label('Status')->options([
                'pending'=>'Menunggu bayar','settled'=>'Lunas','expired'=>'Kedaluwarsa',
                'failed'=>'Gagal','cancelled'=>'Dibatalkan']),
        ])->defaultSort('id','desc');
    }
}
