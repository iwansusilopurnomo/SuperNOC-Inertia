<?php

namespace App\Filament\Resources\Emails\Tables;

use App\Models\Email;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;

class EmailsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Email')
            ->description('Kelola pengiriman dan arsip email terkait jaringan metro.')
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('nama_metro')
                    ->label('Nama Metro')
                    ->badge()
                    ->color(fn (string $state): string => match (strtoupper($state)) {
                        'FIBERSTAR' => 'info',
                        'ICON+' => 'success',
                        default => 'gray',
                    })
                    ->searchable()
                    ->sortable(),

                TextColumn::make('id_metro')
                    ->label('ID Metro')
                    ->copyable()
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('nama_pelanggan')
                    ->label('Nama Pelanggan')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('email_penerima')
                    ->label('Penerima')
                    ->copyable()
                    ->searchable(),

                TextColumn::make('cc_email')
                    ->label('CC')
                    ->badge()
                    ->separator(',')
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->placeholder('-'),

                TextColumn::make('judul_email')
                    ->label('Subjek Email')
                    ->limit(40)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'sent' => 'success',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'sent' => 'Terkirim',
                        default => 'Draft',
                    })
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),
            ])
            ->filters([
                Filter::make('nama_metro')
                    ->label('Nama Metro')
                    ->form([
                        Select::make('nama_metro')
                            ->label('Nama Metro')
                            ->placeholder('Semua Metro')
                            ->options(fn () => Email::query()
                                ->whereNotNull('nama_metro')
                                ->distinct()
                                ->pluck('nama_metro', 'nama_metro')
                                ->toArray()
                            )
                            ->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['nama_metro'], fn ($q, $val) => $q->where('nama_metro', $val))
                    ),

                SelectFilter::make('status')
                    ->label('Status Email')
                    ->options([
                        'draft' => 'Draft',
                        'sent' => 'Terkirim',
                    ]),
            ])
            ->recordActions([
                Action::make('sendEmail')
                    ->label('Kirim')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Email Sekarang?')
                    ->modalDescription(fn (Email $record) => "Email akan dikirimkan ke {$record->email_penerima} dengan subjek: \"{$record->judul_email}\".")
                    ->action(function (Email $record) {
                        try {
                            Mail::send([], [], function ($message) use ($record) {
                                $senderName = auth()->user()?->name ?? config('mail.from.name', 'Iwan Susilo Purnomo');
                                $senderEmail = config('mail.from.address', 'iwan.susilo@gmdp.net.id');

                                $message->from($senderEmail, $senderName)
                                    ->to($record->email_penerima)
                                    ->subject($record->judul_email);

                                if (! empty($record->cc_email) && is_array($record->cc_email)) {
                                    $validCcs = array_filter($record->cc_email);
                                    if (! empty($validCcs)) {
                                        $message->cc($validCcs);
                                    }
                                }

                                $htmlBody = $record->deskripsi_email ?: '<p>(Tanpa isi pesan)</p>';
                                $message->html($htmlBody);
                            });

                            $record->update([
                                'status' => 'sent',
                                'sent_at' => now(),
                            ]);

                            Notification::make()
                                ->title('Email Berhasil Dikirim')
                                ->body("Email ke {$record->email_penerima} berhasil diproses.")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Mengirim Email')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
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
}

