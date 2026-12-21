<?php

namespace App\Filament\Resources\Enquiries\Tables;

use App\Models\Enquiry;
use App\Services\EnquiryService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EnquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('phone')->label('Telepon')->searchable(),
                TextColumn::make('membershipPackage.name')->label('Paket diminati'),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('created_at')->label('Masuk')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('convert')->label('Jadikan member')->color('success')
                    ->visible(fn (Enquiry $record) => $record->status !== 'converted')
                    ->requiresConfirmation()
                    ->action(fn (Enquiry $record) => app(EnquiryService::class)->convertToMember($record)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
