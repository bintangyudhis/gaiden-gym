<?php
namespace App\Filament\Resources\Payments\Tables;
use App\Models\Payment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
class PaymentsTable {
    public static function configure(Table $table): Table {
        return $table->columns([
            TextColumn::make('reference')->label('Referensi')->searchable(),
            TextColumn::make('member.name')->label('Member')->searchable(),
            TextColumn::make('invoice.number')->label('Invoice')->searchable(),
            TextColumn::make('amount')->label('Jumlah')->money('IDR')->sortable(),
            TextColumn::make('method')->label('Metode'),
            TextColumn::make('status')->label('Status')->badge()
                ->formatStateUsing(fn (Payment $r)=>$r->statusLabel())
                ->color(fn (Payment $r)=>match($r->status){'confirmed'=>'success','pending'=>'warning','failed'=>'danger',default=>'gray'}),
            TextColumn::make('paid_at')->label('Dibayar')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('status')->label('Status')->options(['confirmed'=>'Terkonfirmasi','pending'=>'Menunggu','failed'=>'Gagal','refunded'=>'Dikembalikan']),
            SelectFilter::make('method')->label('Metode')->options(['tunai'=>'Tunai','transfer'=>'Transfer','qris'=>'QRIS','kartu'=>'Kartu','gateway'=>'Gateway']),
        ])->defaultSort('id','desc');
    }
}
