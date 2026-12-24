<?php

namespace App\Filament\Resources\PersonalTrainingSessions\Tables;

use App\Models\PersonalTrainingSession;
use App\Services\PersonalTrainingService;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PersonalTrainingSessionsTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('scheduled_at')->label('Waktu sesi')->dateTime('d M Y H:i')->sortable(),
            TextColumn::make('member.name')->label('Member')->searchable(),
            TextColumn::make('trainer.name')->label('Trainer')->searchable(),
            TextColumn::make('duration_minutes')->label('Durasi')->suffix(' menit'),
            TextColumn::make('focus')->label('Fokus latihan'),
            TextColumn::make('status')->label('Status')->badge()
                ->formatStateUsing(fn (PersonalTrainingSession $record) => $record->statusLabel())
                ->color(fn (PersonalTrainingSession $record) => match ($record->status) {
                    'completed' => 'success',
                    'scheduled' => 'info',
                    'no_show' => 'danger',
                    default => 'gray',
                }),
        ])->filters([
            SelectFilter::make('status')->label('Status')->options([
                'scheduled' => 'Terjadwal',
                'completed' => 'Selesai',
                'cancelled' => 'Dibatalkan',
                'no_show' => 'Tidak hadir',
            ]),
        ])->recordActions([
            Action::make('completed')->label('Selesai')->color('success')
                ->visible(fn (PersonalTrainingSession $record) => $record->status === 'scheduled' && $record->scheduled_at->isPast())
                ->action(fn (PersonalTrainingSession $record) => app(PersonalTrainingService::class)->markResult($record, true)),
            Action::make('no_show')->label('Tidak hadir')->color('danger')
                ->visible(fn (PersonalTrainingSession $record) => $record->status === 'scheduled' && $record->scheduled_at->isPast())
                ->action(fn (PersonalTrainingSession $record) => app(PersonalTrainingService::class)->markResult($record, false)),
            Action::make('cancelled')->label('Batalkan')->color('gray')
                ->visible(fn (PersonalTrainingSession $record) => $record->status === 'scheduled' && $record->scheduled_at->isFuture())
                ->action(fn (PersonalTrainingSession $record) => app(PersonalTrainingService::class)->cancel($record)),
        ])->defaultSort('scheduled_at', 'desc');
    }
}
