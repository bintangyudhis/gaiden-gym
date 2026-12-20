<?php

namespace App\Filament\Resources\CheckIns\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CheckInsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member.name')->label('Member')->searchable(),
                TextColumn::make('checked_in_at')->label('Check-in')->dateTime()->sortable(),
                TextColumn::make('checked_out_at')->label('Check-out')->dateTime(),
                TextColumn::make('method')->label('Cara')->badge(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
