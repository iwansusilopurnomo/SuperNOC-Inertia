<?php

namespace App\Filament\Operational\Resources\TroubleCompanies\RelationManagers;

use App\Filament\Operational\Resources\TroubleCompanies\Schemas\TroubleCompanyForm;
use App\Models\Operational\TroubleCompany;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProceduresRelationManager extends RelationManager
{
    protected static string $relationship = 'procedures';

    protected static ?string $title = 'Prosedur';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('sort_order')
                ->default(fn () => $this->getOwnerRecord()->procedures()->count()),
            TextInput::make('title')
                ->label('Judul Prosedur')
                ->required()
                ->maxLength(255),
            Textarea::make('description')
                ->label('Deskripsi')
                ->rows(4)
                ->columnSpanFull(),
            FileUpload::make('image_path')
                ->label('Gambar')
                ->image()
                ->imageEditor()
                ->disk('public')
                ->directory('trouble-procedures')
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->authorizeReorder()
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Prosedur')
                    ->searchable(),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->limit(60)
                    ->wrap(),
                ImageColumn::make('image_path')
                    ->label('Gambar')
                    ->disk('public')
                    ->circular(),
            ])
            ->headerActions([
                CreateAction::make(),
                Action::make('updateProsedur')
                    ->label('Ubah Prosedur & Urutan')
                    ->icon('tabler-pencil')
                    ->color('primary')
                    ->schema([
                        TroubleCompanyForm::proceduresSection(),
                    ])
                    ->mountUsing(function (Schema $schema, TroubleCompany $record): void {
                        $schema->model($record)->fill($record->attributesToArray());
                    })
                    ->record(fn () => $this->getOwnerRecord())
                    ->successNotificationTitle('Prosedur disimpan')
                    ->action(fn (Schema $schema, TroubleCompany $record) => $schema->model($record)->saveRelationships()),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order');
    }
}
