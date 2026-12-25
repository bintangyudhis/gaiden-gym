<?php

namespace App\Filament\Resources\Equipment\Tables;

use App\Models\Equipment;
use App\Services\EquipmentService;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EquipmentTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->label('Kode')->searchable(),
            TextColumn::make('name')->label('Nama alat')->searchable()->sortable(),
            TextColumn::make('category')->label('Kategori'),
            TextColumn::make('quantity')->label('Jumlah'),
            TextColumn::make('location')->label('Lokasi'),
            TextColumn::make('status')->label('Status')->badge()
                ->formatStateUsing(fn (Equipment $record) => $record->statusLabel())
                ->color(fn (Equipment $record) => match ($record->status) {
                    'available' => 'success',
                    'maintenance' => 'warning',
                    'broken' => 'danger',
                    default => 'gray',
                }),
            TextColumn::make('next_maintenance')->label('Perawatan berikutnya')
                ->state(fn (Equipment $record) => $record->nextMaintenanceDue()?->format('d M Y') ?? 'belum dicatat')
                ->badge()
                ->color(fn (Equipment $record) => $record->isMaintenanceDue() ? 'danger' : 'gray'),
        ])->filters([
            SelectFilter::make('status')->label('Status')->options([
                'available' => 'Siap pakai',
                'maintenance' => 'Sedang dirawat',
                'broken' => 'Rusak',
                'retired' => 'Tidak dipakai lagi',
            ]),
        ])->recordActions([
            Action::make('start_maintenance')->label('Mulai rawat')->color('warning')
                ->visible(fn (Equipment $record) => in_array($record->status, ['available', 'broken'], true))
                ->action(fn (Equipment $record) => app(EquipmentService::class)->startMaintenance($record)),
            Action::make('finish_maintenance')->label('Selesai rawat')->color('success')
                ->visible(fn (Equipment $record) => $record->status === 'maintenance')
                ->action(fn (Equipment $record) => app(EquipmentService::class)->finishMaintenance($record)),
            Action::make('broken')->label('Tandai rusak')->color('danger')
                ->visible(fn (Equipment $record) => $record->status === 'available')
                ->action(fn (Equipment $record) => app(EquipmentService::class)->markBroken($record)),
        ])->defaultSort('name');
    }
}
