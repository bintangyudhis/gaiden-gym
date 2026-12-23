<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Models\Invoice;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable(),
                TextColumn::make('member.name')->label('Member')->searchable(),
                TextColumn::make('amount')->label('Jumlah')->money('IDR')->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (Invoice $record) => $record->statusLabel())
                    ->color(fn (Invoice $record) => match (true) {
                        $record->isOverdue() => 'danger',
                        $record->status === 'paid' => 'success',
                        $record->status === 'void' => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('balance')->label('Sisa')->money('IDR')
                    ->state(fn (Invoice $record) => $record->balance()),
                TextColumn::make('due_date')->label('Jatuh tempo')->date()->sortable(),
                TextColumn::make('days_overdue')->label('Terlambat')
                    ->state(fn (Invoice $record) => $record->isOverdue() ? $record->daysOverdue().' hari' : '-'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'unpaid' => 'Belum dibayar',
                    'paid' => 'Lunas',
                    'void' => 'Dibatalkan',
                ]),
                Filter::make('overdue')->label('Lewat jatuh tempo')
                    ->query(fn ($query) => $query->overdue()),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
