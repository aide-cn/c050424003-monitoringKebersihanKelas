<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'Pengguna';
    protected static ?string $modelLabel = 'Pengguna';
    protected static ?string $pluralModelLabel = 'Pengguna';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Akun')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),
                    TextInput::make('password')
                        ->label('Password')
                        ->password()
                        ->revealable()
                        ->required(fn ($record) => $record === null)
                        ->rule(Password::min(6))
                        ->dehydrated(fn ($state) => filled($state))
                        ->dehydrateStateUsing(fn ($state) => Hash::make($state)),
                    Select::make('role')
                        ->label('Role / Peran')
                        ->options([
                            'admin' => 'Admin',
                            'petugas_kebersihan' => 'Petugas Kebersihan',
                            'dosen' => 'Dosen',
                            'mahasiswa' => 'Mahasiswa',
                        ])
                        ->required()
                        ->native(false)
                        ->reactive()
                        ->afterStateUpdated(function ($state, $set) {
                            if ($state !== 'petugas_kebersihan') {
                                $set('gedung', null);
                            }
                        }),
                    Select::make('gedung')
                        ->label('Gedung Tanggung Jawab')
                        ->options(function () {
                            return \App\Models\RuangKelas::distinct()
                                ->pluck('gedung')
                                ->filter()
                                ->mapWithKeys(fn ($g) => [$g => $g])
                                ->toArray();
                        })
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->visible(fn ($get) => $get('role') === 'petugas_kebersihan')
                        ->placeholder('Pilih Gedung'),
                    FileUpload::make('foto_profile')
                        ->label('Foto Profil')
                        ->image()
                        ->disk('public')
                        ->directory('foto-profile')
                        ->nullable(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('foto_profile')
                    ->label('Foto')
                    ->formatStateUsing(fn ($state): string => $state
                        ? '<a href="' . url('api/storage-image/' . $state) . '" target="_blank">'
                            . '<img src="' . url('api/storage-image/' . $state) . '" '
                            . 'style="width:40px;height:40px;object-fit:cover;border-radius:50%;" '
                            . 'alt="Foto Profil" />'
                          . '</a>'
                        : '-'
                    )
                    ->html(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('role')
                    ->label('Role')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'admin' => 'danger',
                        'petugas_kebersihan' => 'warning',
                        'dosen' => 'success',
                        'mahasiswa' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'admin' => 'Admin',
                        'petugas_kebersihan' => 'Petugas',
                        'dosen' => 'Dosen',
                        'mahasiswa' => 'Mahasiswa',
                        default => $state,
                    })
                    ->sortable(),
                TextColumn::make('gedung')
                    ->label('Gedung')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}