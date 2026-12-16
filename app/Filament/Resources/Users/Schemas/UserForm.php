<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
// use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profil Pengguna')
                    ->icon('heroicon-o-identification')
                    ->description('Informasi dasar pengguna seperti nama, email, dan foto profil.')
                    ->schema([
                        TextInput::make('name')
                        ->placeholder('Masukkan nama lengkap pengguna')
                        ->label('Nama Lengkap')
                        ->required(),
                        TextInput::make('email')
                        ->label('Email')
                        ->placeholder('Masukkan alamat email yang valid')
                        ->email()
                        ->required(),
                        TextInput::make('password')
                            ->password()
                            ->required()
                            ->placeholder('Masukkan password pengguna')
                            ->nullable()
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? bcrypt            ($state) : null)
                            ->dehydrated(fn ($state) => filled($state))
                            ->label('Password'),
                    ]),
                
                Section::make('Kontak & Departemen')
                    ->icon('heroicon-o-building-office-2')
                    ->description('Detail kontak pengguna dan departemen tempat bekerja.')
                    ->schema([
                        TextInput::make('phone')
                        ->placeholder('Masukkan nomor telepon aktif')
                        ->label('Nomor Telepon')
                        ->nullable(),
                        Select::make('department')
                            ->label('Departemen')
                            ->placeholder('Pilih departemen')
                            ->default(null)
                            ->options([
                                'NOC' => 'NOC',
                                'Admin' => 'Admin',
                                'Teknisi' => 'Teknisi',
                            ])
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable(),
                    ]),

                Section::make('Keamanan & Akses')
                    ->icon('heroicon-o-shield-check')
                    ->description('Atur role, status, dan kata sandi pengguna.')
                    ->schema([
                    Select::make('roles')
                        ->label('Role')
                        ->multiple()
                        ->options(Role::all()->pluck('name', 'name')->mapWithKeys(fn($name) => [
                            $name => str($name)->replace('_', ' ')->title()
                        ]))
                        ->preload(),

                // Toggle::make('is_active')
                //     ->label('Akun Aktif')
                //     ->default(true)
                //     ->helperText('Matikan untuk menonaktifkan akses login pengguna ini.'),
                ]),
            ]);
    }
}
