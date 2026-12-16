<?php

namespace App\Filament\Resources\WhatsappMessages\Tables;

use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
// use Illuminate\Support\Facades\DB;
use Filament\Tables\Table;

class WhatsappMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Pesan WhatsApp Masuk')
            ->description('Semua pesan dari webhook GoWA yang tercatat otomatis.')
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->whereBetween('created_at', [now()->utc()->subDays(3)->startOfDay(), now()->utc()->endOfDay()])
                ->whereRaw("coalesce(lower(json_extract(coalesce(payload, json('{}')), '$.direction')),'incoming') = 'incoming'")
                ->where(function (Builder $query) {
                    $query->whereNull('device_id')
                        ->orWhere(function (Builder $q) {
                            $q->where('device_id', 'not like', '%@g.us')
                              ->where('device_id', 'not like', '%status@broadcast%');
                        });
                })
                ->where(function (Builder $query) {
                    $query->whereNull('from')
                        ->orWhere(function (Builder $q) {
                            $q->where('from', 'not like', '%@g.us')
                              ->where('from', 'not like', '%status@broadcast%');
                        });
                })
                ->where(function (Builder $query) {
                    $query->whereNull('device_id')
                        ->orWhereNull('from')
                        ->orWhereColumn('device_id', '!=', 'from');
                })
                ->where(function (Builder $query) {
                    $botNumber = explode(':', env('GOWA_DEVICE_ID', ''))[0];
                    $botNumber = str_replace(['@s.whatsapp.net', '@lid'], '', $botNumber);
                    
                    if (filled($botNumber)) {
                        $query->where('from', '!=', $botNumber);
                    }
                })
            )
            ->paginated([10, 25, 50, 100])
            ->columns([
                TextColumn::make('created_at')->label('Diterima')->dateTime()->sortable(),
                TextColumn::make('event')->label('Event')->badge()->sortable()->searchable(),
                TextColumn::make('device_id')->label('Device ID')->searchable()->wrap(),
                TextColumn::make('from')->label('Dari')->formatStateUsing(fn ($state, $record) =>
                    filled($record->payload['push_name'] ?? null)
                        ? $record->payload['push_name']
                        : (filled($record->payload['profile']['name'] ?? null)
                            ? $record->payload['profile']['name']
                            : (filled($record->payload['contact']['name'] ?? null)
                                ? $record->payload['contact']['name']
                                : ($state ?? 'unknown')))
                )->searchable()->wrap(),
                TextColumn::make('body')->label('Pesan')->wrap()->searchable(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}