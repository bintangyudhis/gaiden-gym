<?php
namespace App\Filament\Resources\NotificationOutbox;

use App\Filament\Resources\Concerns\AdminOnlyDelete;
use App\Filament\Resources\NotificationOutbox\Pages\ListNotificationOutbox;
use App\Filament\Resources\NotificationOutbox\Tables\NotificationOutboxTable;
use App\Models\NotificationOutbox;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
class NotificationOutboxResource extends Resource {
    protected static ?string $model = NotificationOutbox::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;
    protected static ?string $navigationLabel = 'Antrean Notifikasi';
    protected static ?string $modelLabel = 'Notifikasi';
    protected static ?string $pluralModelLabel = 'Antrean Notifikasi';
    protected static string|UnitEnum|null $navigationGroup = 'Operasional';
    public static function table(Table $table): Table { return NotificationOutboxTable::configure($table); }
    public static function getPages(): array { return ['index'=>ListNotificationOutbox::route('/')]; }
    public static function canCreate(): bool { return false; }
}
