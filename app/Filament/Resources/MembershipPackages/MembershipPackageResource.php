<?php

namespace App\Filament\Resources\MembershipPackages;

use App\Filament\Resources\Concerns\AdminOnlyDelete;
use App\Filament\Resources\Concerns\PermissionWrites;

use App\Filament\Resources\MembershipPackages\Pages\CreateMembershipPackage;
use App\Filament\Resources\MembershipPackages\Pages\EditMembershipPackage;
use App\Filament\Resources\MembershipPackages\Pages\ListMembershipPackages;
use App\Filament\Resources\MembershipPackages\Schemas\MembershipPackageForm;
use App\Filament\Resources\MembershipPackages\Tables\MembershipPackagesTable;
use App\Models\MembershipPackage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MembershipPackageResource extends Resource
{
    use AdminOnlyDelete;
    use PermissionWrites;

    protected static function writePermission(): string
    {
        return 'kelola paket';
    }

    protected static ?string $model = MembershipPackage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Paket Membership';

    protected static ?string $modelLabel = 'Paket Membership';

    protected static ?string $pluralModelLabel = 'Paket Membership';

    protected static string|UnitEnum|null $navigationGroup = 'Membership';

    public static function form(Schema $schema): Schema
    {
        return MembershipPackageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MembershipPackagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembershipPackages::route('/'),
            'create' => CreateMembershipPackage::route('/create'),
            'edit' => EditMembershipPackage::route('/{record}/edit'),
        ];
    }
}
