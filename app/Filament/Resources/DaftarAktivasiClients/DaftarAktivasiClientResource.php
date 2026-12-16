<?php

namespace App\Filament\Resources\DaftarAktivasiClients;

// use App\Filament\Resources\DaftarAktivasiClients\Pages\CreateDaftarAktivasiClient;
// use App\Filament\Resources\DaftarAktivasiClients\Pages\EditDaftarAktivasiClient;
use App\Filament\Resources\DaftarAktivasiClients\Pages\CreateDaftarAktivasiClient;
use App\Filament\Resources\DaftarAktivasiClients\Pages\EditDaftarAktivasiClient;
use App\Filament\Resources\DaftarAktivasiClients\Pages\ListDaftarAktivasiClients;
use App\Filament\Resources\DaftarAktivasiClients\Pages\ViewDaftarAktivasiClient;
use App\Filament\Resources\DaftarAktivasiClients\Schemas\DaftarAktivasiClientForm;
use App\Filament\Resources\DaftarAktivasiClients\Schemas\DaftarAktivasiClientInfolist;
use App\Filament\Resources\DaftarAktivasiClients\Tables\DaftarAktivasiClientsTable;
use App\Models\DaftarAktivasiClient;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DaftarAktivasiClientResource extends Resource
{
    protected static ?string $model = DaftarAktivasiClient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    public static function getNavigationGroup(): ?string
    {
        return 'Client Management';
    }

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Aktivasi Reseller';

    protected static ?string $pluralModelLabel = 'Daftar Aktivasi Client';

    protected static ?string $modelLabel = 'Daftar Aktivasi Client';

    protected static ?string $slug = 'daftar-aktivasi-clients';

    public static function form(Schema $schema): Schema
    {
        return DaftarAktivasiClientForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DaftarAktivasiClientsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return DaftarAktivasiClientInfolist::configure($schema);
    }
    public static function getPages(): array
    {
        return [
            'index' => ListDaftarAktivasiClients::route('/'),
            'create' => CreateDaftarAktivasiClient::route('/create'),
            'edit' => EditDaftarAktivasiClient::route('/{record}/edit'),
            'view' => ViewDaftarAktivasiClient::route('/{record}'),
        ];
    }
}
