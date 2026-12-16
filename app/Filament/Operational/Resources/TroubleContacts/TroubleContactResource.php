<?php

namespace App\Filament\Operational\Resources\TroubleContacts;

use App\Filament\Operational\Resources\TroubleContacts\Pages\CreateTroubleContact;
use App\Filament\Operational\Resources\TroubleContacts\Pages\EditTroubleContact;
use App\Filament\Operational\Resources\TroubleContacts\Pages\ListTroubleContacts;
use App\Filament\Operational\Resources\TroubleContacts\Pages\ViewTroubleContact;
use App\Filament\Operational\Resources\TroubleContacts\Schemas\TroubleContactForm;
use App\Filament\Operational\Resources\TroubleContacts\Schemas\TroubleContactInfolist;
use App\Models\Operational\TroubleContact;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TroubleContactResource extends Resource
{
    protected static ?string $model = TroubleContact::class;

    protected static ?string $slug = 'contact';

    /**
     * Digabung ke dalam menu Perusahaan Gangguan (TroubleCompanyResource).
     */
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Kontak';

    protected static ?string $modelLabel = 'Kontak Gangguan';

    protected static ?string $pluralModelLabel = 'Kontak Gangguan';

    protected static string|BackedEnum|null $navigationIcon = 'tabler-phone';

    protected static UnitEnum|string|null $navigationGroup = 'Support';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }

    public static function form(Schema $schema): Schema
    {
        return TroubleContactForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge(),
                TextColumn::make('company')
                    ->label('Perusahaan')
                    ->searchable(),
                TextColumn::make('phone_display')
                    ->label('Nomor Telepon'),
                TextColumn::make('email_display')
                    ->label('Email'),
                TextColumn::make('portal_link_display')
                    ->label('Link Portal'),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function infolist(Schema $schema): Schema
    {
        return TroubleContactInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTroubleContacts::route('/'),
            'create' => CreateTroubleContact::route('/create'),
            'view' => ViewTroubleContact::route('/{record}'),
            'edit' => EditTroubleContact::route('/{record}/edit'),
        ];
    }
}
