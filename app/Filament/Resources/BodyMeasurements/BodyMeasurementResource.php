<?php

namespace App\Filament\Resources\BodyMeasurements;

use App\Filament\Resources\Concerns\AdminOnlyDelete;

use App\Filament\Resources\BodyMeasurements\Pages\CreateBodyMeasurement;
use App\Filament\Resources\BodyMeasurements\Pages\EditBodyMeasurement;
use App\Filament\Resources\BodyMeasurements\Pages\ListBodyMeasurements;
use App\Filament\Resources\BodyMeasurements\Schemas\BodyMeasurementForm;
use App\Filament\Resources\BodyMeasurements\Tables\BodyMeasurementsTable;
use App\Models\BodyMeasurement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BodyMeasurementResource extends Resource
{
    use AdminOnlyDelete;

    protected static ?string $model = BodyMeasurement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $navigationLabel = 'Pengukuran Badan';

    protected static ?string $modelLabel = 'Pengukuran Badan';

    protected static ?string $pluralModelLabel = 'Pengukuran Badan';

    protected static string|UnitEnum|null $navigationGroup = 'Membership';

    public static function form(Schema $schema): Schema
    {
        return BodyMeasurementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BodyMeasurementsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBodyMeasurements::route('/'),
            'create' => CreateBodyMeasurement::route('/create'),
            'edit' => EditBodyMeasurement::route('/{record}/edit'),
        ];
    }
}
