<?php

namespace App\Filament\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Menghapus data panel hanya untuk admin. Staff tetap bisa melihat
 * dan mengerjakan operasional harian, tetapi tidak bisa menghapus
 * member, invoice, atau data lain beserta turunannya.
 */
trait AdminOnlyDelete
{
    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }
}
