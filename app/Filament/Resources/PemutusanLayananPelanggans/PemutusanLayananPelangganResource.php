<?php

namespace App\Filament\Resources\PemutusanLayananPelanggans;

use App\Filament\Resources\PemutusanLayananPelanggans\Pages\CreatePemutusanLayananPelanggan;
use App\Filament\Resources\PemutusanLayananPelanggans\Pages\EditPemutusanLayananPelanggan;
use App\Filament\Resources\PemutusanLayananPelanggans\Pages\ListPemutusanLayananPelanggans;
use App\Filament\Resources\PemutusanLayananPelanggans\Schemas\PemutusanLayananPelangganForm;
use App\Filament\Resources\PemutusanLayananPelanggans\Tables\PemutusanLayananPelanggansTable;
use App\Models\PemutusanLayananPelanggan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PemutusanLayananPelangganResource extends Resource
{
    protected static ?string $model = PemutusanLayananPelanggan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function getNavigationGroup(): ?string
    {
        return 'Request List';
    }

    // protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Pemutusan Layanan';

    protected static ?string $pluralModelLabel = 'Pemutusan Layanan Pelanggan';

    protected static ?string $modelLabel = 'Form Pemutusan Layanan Pelanggan';

    protected static ?string $slug = 'pemutusan-layanan-pelanggan';

    public static function form(Schema $schema): Schema
    {
        return PemutusanLayananPelangganForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PemutusanLayananPelanggansTable::configure($table);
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
            'index' => ListPemutusanLayananPelanggans::route('/'),
            'create' => CreatePemutusanLayananPelanggan::route('/create'),
            'edit' => EditPemutusanLayananPelanggan::route('/{record}/edit'),
        ];
    }
}
