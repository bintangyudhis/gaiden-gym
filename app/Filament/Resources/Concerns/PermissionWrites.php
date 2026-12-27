<?php

namespace App\Filament\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Tulis data sensitif mengikuti permission Spatie yang sudah
 * disiapkan RoleSeeder, misalnya kelola keuangan untuk invoice
 * dan kupon, kelola paket untuk paket membership.
 */
trait PermissionWrites
{
    protected static function writePermission(): string
    {
        return 'kelola keuangan';
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can(static::writePermission()) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can(static::writePermission()) ?? false;
    }
}
