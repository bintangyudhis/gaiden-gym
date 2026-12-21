<?php

namespace App\Filament\Resources\Memberships\Tables;

use App\Models\Membership;
use App\Services\MembershipService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MembershipsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member.name')->label('Member')->searchable(),
                TextColumn::make('membershipPackage.name')->label('Paket'),
                TextColumn::make('starts_at')->label('Mulai')->date()->sortable(),
                TextColumn::make('ends_at')->label('Berakhir')->date()->sortable(),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                Action::make('freeze')->label('Bekukan')->color('warning')
                    ->visible(fn (Membership $record) => $record->status === 'active')
                    ->requiresConfirmation()
                    ->action(fn (Membership $record) => app(MembershipService::class)->freeze($record)),
                Action::make('unfreeze')->label('Cairkan')->color('success')
                    ->visible(fn (Membership $record) => $record->status === 'frozen')
                    ->requiresConfirmation()
                    ->action(fn (Membership $record) => app(MembershipService::class)->unfreeze($record)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
