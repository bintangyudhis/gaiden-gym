<?php

namespace App\Filament\Resources\Members\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member_code')->label('Kode member')->searchable()->copyable(),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('phone')->label('Telepon')->searchable(),
                TextColumn::make('joined_at')->label('Gabung')->date()->sortable(),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
