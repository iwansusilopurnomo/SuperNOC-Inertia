<?php

namespace App\Filament\Resources\PemasanganEndUsers;

use App\Filament\Resources\PemasanganEndUsers\Pages\CreatePemasanganEndUser;
use App\Filament\Resources\PemasanganEndUsers\Pages\EditPemasanganEndUser;
use App\Filament\Resources\PemasanganEndUsers\Pages\ListPemasanganEndUsers;
use App\Filament\Resources\PemasanganEndUsers\Schemas\PemasanganEndUserForm;
use App\Filament\Resources\PemasanganEndUsers\Tables\PemasanganEndUsersTable;
use App\Models\PemasanganEndUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PemasanganEndUserResource extends Resource
{
    protected static ?string $model = PemasanganEndUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWifi;

    public static function getNavigationGroup(): ?string
    {
        return 'Client Management';
    }

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Pemasangan End User';

    protected static ?string $modelLabel = 'Pemasangan End User';

    protected static ?string $pluralModelLabel = 'Pemasangan End User';

    public static function form(Schema $schema): Schema
    {
        return PemasanganEndUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PemasanganEndUsersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPemasanganEndUsers::route('/'),
            'create' => CreatePemasanganEndUser::route('/create'),
            'edit' => EditPemasanganEndUser::route('/{record}/edit'),
        ];
    }
}
