<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JadwalTugasResource\Pages;
use App\Models\JadwalTugas;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class JadwalTugasResource extends Resource
{
    protected static ?string $model = JadwalTugas::class;
    protected static BackedEnum | string | null $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationLabel = 'Jadwal Tugas';
    protected static ?string $modelLabel = 'Jadwal Tugas';
    protected static ?string $pluralModelLabel = 'Jadwal Tugas';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Penugasan')
                ->schema([
                    Select::make('petugas_id')
                        ->label('Petugas')
                        ->relationship('petugas', 'name', fn ($query) => $query->where('role', 'petugas_kebersihan'))
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('ruang_kelas_id')
                        ->label('Ruang Kelas')
                        ->relationship('ruangKelas', 'nama_ruangan')
                        ->searchable()
                        ->preload()
                        ->required(),
                    DatePicker::make('tanggal_tugas')
                        ->label('Tanggal Tugas')
                        ->default(now())
                        ->required(),
                    Select::make('status')
                        ->options([
                            'belum dibersihkan' => 'Belum Dibersihkan',
                            'sudah dibersihkan' => 'Sudah Dibersihkan',
                        ])
                        ->default('belum dibersihkan')
                        ->required(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('petugas.name')
                    ->label('Petugas')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ruangKelas.nama_ruangan')
                    ->label('Ruang Kelas')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tanggal_tugas')
                    ->label('Tanggal Tugas')
                    ->formatStateUsing(fn ($state): string => Carbon::parse($state)->translatedFormat('d M Y'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status Kebersihan')
                    ->badge()
                    ->color(fn (string $state): string => match($state) {
                        'sudah dibersihkan' => 'success',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('arsip.id')
                    ->label('Status Arsip')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Arsip' : 'Aktif')
                    ->color(fn ($state) => $state ? 'gray' : 'success'),
                // Kolom Foto Bukti - tampilkan thumbnail dengan link ke endpoint storage-image
                TextColumn::make('foto_bukti_path')
                    ->label('Foto Bukti')
                    ->formatStateUsing(fn ($state): string => $state
                        ? '<a href="' . url('api/storage-image/' . $state) . '" target="_blank">'
                            . '<img src="' . url('api/storage-image/' . $state) . '" '
                            . 'style="width:100px;height:80px;object-fit:cover;border-radius:4px;" '
                            . 'alt="Foto Bukti" />'
                          . '</a>'
                        : '-'
                    )
                    ->html(),
                // Kolom Rating - ambil rata-rata rating dari relasi penilaian
                TextColumn::make('id')
                    ->label('Rating')
                    ->formatStateUsing(function ($state, $record): string {
                        $avgRating = $record->penilaian()->avg('rating');
                        if (!$avgRating) return '-';
                        $stars = str_repeat('⭐', (int) round($avgRating));
                        return "$stars (" . number_format($avgRating, 1) . ')';
                    })
                    ->html(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'belum dibersihkan' => 'Belum Dibersihkan',
                        'sudah dibersihkan' => 'Sudah Dibersihkan',
                    ]),
                SelectFilter::make('arsip')
                    ->label('Status Arsip')
                    ->options([
                        'active' => 'Aktif (Belum Diarsipkan)',
                        'archived' => 'Diarsipkan',
                    ])
                    ->query(function ($query, array $data) {
                        if ($data['value'] === 'active') {
                            return $query->doesntHave('arsip');
                        }
                        if ($data['value'] === 'archived') {
                            return $query->has('arsip');
                        }
                        return $query;
                    }),
                SelectFilter::make('periode')
                    ->label('Periode Tanggal')
                    ->options([
                        'today' => 'Hari Ini',
                        'week' => 'Minggu Ini',
                        'month' => 'Bulan Ini',
                    ])
                    ->query(function ($query, array $data) {
                        if ($data['value'] === 'today') {
                            return $query->whereDate('tanggal_tugas', now()->toDateString());
                        }
                        if ($data['value'] === 'week') {
                            return $query->whereBetween('tanggal_tugas', [
                                now()->startOfWeek()->toDateString(),
                                now()->endOfWeek()->toDateString(),
                            ]);
                        }
                        if ($data['value'] === 'month') {
                            return $query->whereMonth('tanggal_tugas', now()->month)
                                ->whereYear('tanggal_tugas', now()->year);
                        }
                        return $query;
                    }),
                Filter::make('tanggal_range')
                    ->label('Rentang Tanggal')
                    ->form([
                        DatePicker::make('dari_tanggal')
                            ->label('Dari Tanggal')
                            ->native(false)
                            ->displayFormat('d M Y'),
                        DatePicker::make('sampai_tanggal')
                            ->label('Sampai Tanggal')
                            ->native(false)
                            ->displayFormat('d M Y'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when(
                                $data['dari_tanggal'],
                                fn ($query, $date) => $query->whereDate('tanggal_tugas', '>=', $date),
                            )
                            ->when(
                                $data['sampai_tanggal'],
                                fn ($query, $date) => $query->whereDate('tanggal_tugas', '<=', $date),
                            );
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('exportExcel')
                        ->label('Ekspor Excel')
                        ->icon('heroicon-o-document-text')
                        ->action(function (Collection $records) {
                            $records->loadMissing(['petugas', 'ruangKelas', 'penilaian']);
                            return response()->streamDownload(function () use ($records): void {
                                $handle = fopen('php://output', 'w');
                                fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
                                fputcsv($handle, ['No', 'Petugas', 'Ruang Kelas', 'Tanggal Tugas', 'Status Kebersihan', 'Rating Dosen']);
                                foreach ($records as $index => $record) {
                                    $avgRating = $record->penilaian->avg('rating');
                                    fputcsv($handle, [
                                        $index + 1,
                                        $record->petugas?->name ?? '-',
                                        $record->ruangKelas?->nama_ruangan ?? '-',
                                        $record->tanggal_tugas?->format('Y-m-d') ?? '-',
                                        $record->status,
                                        $avgRating ? number_format($avgRating, 1) . ' / 5' : 'Belum dinilai',
                                    ]);
                                }
                                fclose($handle);
                            }, 'rekap-jadwal-tugas-' . now()->format('Ymd_His') . '.csv');
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('exportPdf')
                        ->label('Ekspor PDF')
                        ->icon('heroicon-o-document-arrow-down')
                        ->action(function (Collection $records) {
                            $records->loadMissing(['petugas', 'ruangKelas', 'penilaian']);
                            return response()->streamDownload(function () use ($records): void {
                                echo Pdf::loadView('pdf.jadwal-tugas-rekap', [
                                    'records' => $records,
                                ])->output();
                            }, 'rekap-jadwal-tugas-' . now()->format('Ymd_His') . '.pdf');
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJadwalTugas::route('/'),
            'create' => Pages\CreateJadwalTugas::route('/create'),
            'edit' => Pages\EditJadwalTugas::route('/{record}/edit'),
        ];
    }
}