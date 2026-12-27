<?php

namespace App\Filament\Resources\PersonalTrainingSessions;

use App\Filament\Resources\Concerns\AdminOnlyDelete;

use App\Filament\Resources\PersonalTrainingSessions\Pages\CreatePersonalTrainingSession;
use App\Filament\Resources\PersonalTrainingSessions\Pages\EditPersonalTrainingSession;
use App\Filament\Resources\PersonalTrainingSessions\Pages\ListPersonalTrainingSessions;
use App\Filament\Resources\PersonalTrainingSessions\Schemas\PersonalTrainingSessionForm;
use App\Filament\Resources\PersonalTrainingSessions\Tables\PersonalTrainingSessionsTable;
use App\Models\PersonalTrainingSession;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PersonalTrainingSessionResource extends Resource
{
    use AdminOnlyDelete;

    protected static ?string $model = PersonalTrainingSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static ?string $navigationLabel = 'Sesi Personal Training';

    protected static ?string $modelLabel = 'Sesi Personal Training';

    protected static ?string $pluralModelLabel = 'Sesi Personal Training';

    protected static string|UnitEnum|null $navigationGroup = 'Kelas';

    public static function form(Schema $schema): Schema
    {
        return PersonalTrainingSessionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PersonalTrainingSessionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPersonalTrainingSessions::route('/'),
            'create' => CreatePersonalTrainingSession::route('/create'),
            'edit' => EditPersonalTrainingSession::route('/{record}/edit'),
        ];
    }
}
