<?php

namespace App\Filament\Resources\Coupons\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->badge(),
                TextColumn::make('name')->label('Nama promo')->searchable(),
                TextColumn::make('discount_percent')->label('Diskon')->suffix('%'),
                TextColumn::make('valid_until')->label('Sampai')->date()->sortable(),
                TextColumn::make('used_count')->label('Terpakai'),
                TextColumn::make('max_uses')->label('Kuota')->placeholder('Tanpa batas'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
