<?php
namespace App\Filament\Resources\PaymentAttempts;

use App\Filament\Resources\Concerns\AdminOnlyDelete;
use App\Filament\Resources\PaymentAttempts\Pages\ListPaymentAttempts;
use App\Filament\Resources\PaymentAttempts\Tables\PaymentAttemptsTable;
use App\Models\PaymentAttempt;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
class PaymentAttemptResource extends Resource {
    protected static ?string $model = PaymentAttempt::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;
    protected static ?string $navigationLabel = 'Bayar Online';
    protected static ?string $modelLabel = 'Percobaan Bayar';
    protected static ?string $pluralModelLabel = 'Bayar Online';
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';
    public static function table(Table $table): Table { return PaymentAttemptsTable::configure($table); }
    public static function getPages(): array { return ['index'=>ListPaymentAttempts::route('/')]; }
    public static function canCreate(): bool { return false; }
}
