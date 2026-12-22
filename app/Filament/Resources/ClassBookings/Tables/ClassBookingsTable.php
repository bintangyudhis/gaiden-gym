<?php

namespace App\Filament\Resources\ClassBookings\Tables;

use App\Models\ClassBooking;
use App\Services\ClassBookingService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClassBookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member.name')->label('Member')->searchable(),
                TextColumn::make('gymClass.name')->label('Kelas'),
                TextColumn::make('booking_date')->label('Tanggal')->date()->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => [
                        'booked' => 'Terdaftar',
                        'waitlisted' => 'Daftar tunggu',
                        'attended' => 'Hadir',
                        'no_show' => 'Tidak hadir',
                        'cancelled' => 'Batal',
                    ][$state] ?? $state),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'booked' => 'Terdaftar',
                    'waitlisted' => 'Daftar tunggu',
                    'attended' => 'Hadir',
                    'no_show' => 'Tidak hadir',
                    'cancelled' => 'Batal',
                ]),
            ])
            ->recordActions([
                Action::make('promote')->label('Naikkan antrean')->color('warning')
                    ->visible(fn (ClassBooking $record) => $record->status === 'waitlisted')
                    ->action(fn (ClassBooking $record) => app(ClassBookingService::class)
                        ->promoteWaitlist($record->gym_class_id, $record->booking_date->toDateString())),
                Action::make('attended')->label('Hadir')->color('success')
                    ->visible(fn (ClassBooking $record) => $record->status === 'booked' && ! $record->booking_date->isFuture())
                    ->action(fn (ClassBooking $record) => app(ClassBookingService::class)->markAttendance($record, true)),
                Action::make('no_show')->label('Tidak hadir')->color('danger')
                    ->visible(fn (ClassBooking $record) => $record->status === 'booked' && ! $record->booking_date->isFuture())
                    ->action(fn (ClassBooking $record) => app(ClassBookingService::class)->markAttendance($record, false)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
