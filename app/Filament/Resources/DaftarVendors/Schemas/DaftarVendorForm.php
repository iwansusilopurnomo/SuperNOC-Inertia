<?php

namespace App\Filament\Resources\DaftarVendors\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DaftarVendorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Form Daftar Vendor')
                ->description('Data identitas vendor dan sales penanggung jawab.')
                ->icon('heroicon-o-user')
                ->schema([
                    TextInput::make('nama_vendor')
                    ->label('Nama Vendor')
                    ->placeholder('Masukkan nama vendor')
                    ->required(),
                    TextInput::make('alamat_vendor')
                    ->label('Alamat Vendor')
                    ->placeholder('Masukkan alamat vendor')
                    ->required(),
                    TextInput::make('nama_sales')
                    ->label('Nama Sales')
                    ->placeholder('Masukkan nama sales penanggung jawab')
                    ->required(),
                    TextInput::make('telp_sales')
                    ->label('Nomor Telepon Sales')
                    ->placeholder('Masukkan nomor telepon sales'),
                    TextInput::make('acc_vendor')
                    ->label('Account Vendor')
                    ->placeholder('Masukkan akun vendor yang dipakai')
                    ->required(),
                    TextInput::make('otc_vendor')
                    ->label('OTC Vendor')
                    ->placeholder('Masukkan biaya otc vendor.')
                    ->required()
                    ->prefix('Rp')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (callable $set, $state) {
                        $numeric = preg_replace('/\D/', '', (string) $state);
                        $set('otc_vendor', $numeric === '' ? '' : number_format((int) $numeric, 0, ',', '.'));
                    })
                    ->dehydrateStateUsing(fn ($state) => preg_replace('/\D/', '', (string) $state)),
                    TextInput::make('payment_vendor')
                    ->label('Payment Vendor')
                    ->placeholder('Masukkan metode pembayaran vendor yang dipakai')
                    ->required(),
                ])->columns(3)->columnSpanFull(),
            ]);
    }
}
