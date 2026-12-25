<?php

namespace App\Filament\Resources\ClosureDays\Tables;

use App\Models\ClosureDay;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClosureDaysTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('closed_on')->label('Tanggal tutup')->date('d M Y')->sortable(),
            TextColumn::make('name')->label('Alasan libur')->searchable(),
            TextColumn::make('note')->label('Catatan'),
            TextColumn::make('status')->label('Keterangan')->badge()
                ->state(fn (ClosureDay $record) => $record->closed_on->isPast() && ! $record->closed_on->isToday() ? 'Sudah lewat' : 'Akan datang')
                ->color(fn (ClosureDay $record) => $record->closed_on->isPast() && ! $record->closed_on->isToday() ? 'gray' : 'warning'),
        ])->defaultSort('closed_on', 'desc');
    }
}
