<?php

declare(strict_types=1);

namespace App\Filament\Resources\Signalements;

use App\Filament\Resources\Signalements\Pages\CreateSignalement;
use App\Filament\Resources\Signalements\Pages\EditSignalement;
use App\Filament\Resources\Signalements\Pages\ListSignalements;
use App\Filament\Resources\Signalements\Schemas\SignalementForm;
use App\Filament\Resources\Signalements\Tables\SignalementsTable;
use App\Models\Signalement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SignalementResource extends Resource
{
    protected static ?string $model = Signalement::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-flag';

    protected static ?string $navigationLabel = 'Signalements';

    protected static ?string $modelLabel = 'signalement';

    protected static ?string $pluralModelLabel = 'signalements';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = Signalement::where('statut', 'en_attente')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return SignalementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SignalementsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSignalements::route('/'),
            'create' => CreateSignalement::route('/create'),
            'edit' => EditSignalement::route('/{record}/edit'),
        ];
    }
}
