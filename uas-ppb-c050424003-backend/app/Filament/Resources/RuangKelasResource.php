<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RuangKelasResource\Pages;
use App\Models\RuangKelas;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use BackedEnum;

class RuangKelasResource extends Resource
{
    protected static ?string $model = RuangKelas::class;
    protected static BackedEnum | string | null $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationLabel = 'Ruang Kelas';
    protected static ?string $modelLabel = 'Ruang Kelas';
    protected static ?string $pluralModelLabel = 'Ruang Kelas';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Ruang Kelas')
                ->description('Masukkan detail nama ruangan dan lokasi gedung.')
                ->schema([
                    TextInput::make('nama_ruangan')
                        ->label('Nama Ruangan')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('Contoh: Ruang Teori 1'),
                    Select::make('gedung')
                        ->label('Gedung')
                        ->required()
                        ->options([
                            'Gedung Utama' => 'Gedung Utama',
                            'Gedung A' => 'Gedung A',
                            'Gedung B' => 'Gedung B',
                            'Laboratorium' => 'Laboratorium',
                        ])
                        ->searchable(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_ruangan')
                    ->label('Nama Ruangan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('gedung')
                    ->label('Gedung')
                    ->searchable()
                    ->sortable(),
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
            'index' => Pages\ListRuangKelas::route('/'),
            'create' => Pages\CreateRuangKelas::route('/create'),
            'edit' => Pages\EditRuangKelas::route('/{record}/edit'),
        ];
    }
}