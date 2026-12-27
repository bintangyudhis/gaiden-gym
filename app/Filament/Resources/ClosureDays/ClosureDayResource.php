<?php

namespace App\Filament\Resources\ClosureDays;

use App\Filament\Resources\Concerns\AdminOnlyDelete;

use App\Filament\Resources\ClosureDays\Pages\CreateClosureDay;
use App\Filament\Resources\ClosureDays\Pages\EditClosureDay;
use App\Filament\Resources\ClosureDays\Pages\ListClosureDays;
use App\Filament\Resources\ClosureDays\Schemas\ClosureDayForm;
use App\Filament\Resources\ClosureDays\Tables\ClosureDaysTable;
use App\Models\ClosureDay;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ClosureDayResource extends Resource
{
    use AdminOnlyDelete;

    protected static ?string $model = ClosureDay::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Hari Libur';

    protected static ?string $modelLabel = 'Hari Libur';

    protected static ?string $pluralModelLabel = 'Hari Libur';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    public static function form(Schema $schema): Schema
    {
        return ClosureDayForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClosureDaysTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClosureDays::route('/'),
            'create' => CreateClosureDay::route('/create'),
            'edit' => EditClosureDay::route('/{record}/edit'),
        ];
    }
}
