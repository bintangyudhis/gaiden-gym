<?php
namespace App\Filament\Resources\NotificationOutbox\Tables;
use App\Models\NotificationOutbox;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
class NotificationOutboxTable {
    public static function configure(Table $table): Table {
        return $table->columns([
            TextColumn::make('member.name')->label('Member')->searchable(),
            TextColumn::make('channel')->label('Kanal')
                ->formatStateUsing(fn (string $state)=>$state === 'email' ? 'Email' : 'WhatsApp'),
            TextColumn::make('recipient')->label('Penerima')->searchable(),
            TextColumn::make('template')->label('Jenis'),
            TextColumn::make('message')->label('Pesan')->limit(60)->wrap(),
            TextColumn::make('status')->label('Status')->badge()
                ->formatStateUsing(fn (NotificationOutbox $r)=>$r->statusLabel())
                ->color(fn (NotificationOutbox $r)=>match($r->status){'sent'=>'success','pending'=>'warning','failed'=>'danger',default=>'gray'}),
            TextColumn::make('attempts')->label('Percobaan'),
            TextColumn::make('last_error')->label('Galat terakhir')->limit(40)->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('sent_at')->label('Terkirim')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('status')->label('Status')->options(['pending'=>'Menunggu kirim','sent'=>'Terkirim','failed'=>'Gagal kirim']),
            SelectFilter::make('channel')->label('Kanal')->options(['whatsapp'=>'WhatsApp','email'=>'Email']),
        ])->recordActions([
            Action::make('cobaLagi')->label('Coba lagi')->icon('heroicon-o-arrow-path')
                ->visible(fn (NotificationOutbox $r)=>$r->status === 'failed')
                ->action(function (NotificationOutbox $r) {
                    $r->update(['status'=>'pending','attempts'=>0,'next_retry_at'=>null]);
                    Notification::make()->title('Notifikasi masuk antrean lagi')->success()->send();
                }),
        ])->defaultSort('id','desc');
    }
}
