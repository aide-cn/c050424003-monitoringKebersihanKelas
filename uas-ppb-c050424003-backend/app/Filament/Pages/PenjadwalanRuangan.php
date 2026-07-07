<?php

namespace App\Filament\Pages;

use App\Models\JadwalTugas;
use App\Models\RuangKelas;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class PenjadwalanRuangan extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationLabel = 'Penjadwalan Ruangan';
    protected static ?string $title = 'Penjadwalan Seluruh Ruangan';
    protected static ?string $description = 'Jadwalkan seluruh ruangan untuk dibersihkan pada tanggal tertentu';
    protected string $view = 'filament.pages.penjadwalan-ruangan';

    public ?string $tanggalPenjadwalan = null;
    public ?int $petugasId = null;
    public array $selectedRuangan = [];
    public ?string $petugasGedung = null;

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                DatePicker::make('tanggalPenjadwalan')
                    ->label('Tanggal Penjadwalan')
                    ->required()
                    ->native(false)
                    ->displayFormat('d M Y')
                    ->minDate(now()->toDateString())
                    ->default(now()->toDateString()),
                    
                Select::make('petugasId')
                    ->label('Petugas Kebersihan')
                    ->options(function () {
                        return User::where('role', 'petugas_kebersihan')
                            ->get()
                            ->mapWithKeys(function ($user) {
                                $gedung = $user->gedung ?? 'Belum ditentukan';
                                return [$user->id => "{$user->name} (Gedung: {$gedung})"];
                            });
                    })
                    ->searchable()
                    ->preload()
                    ->required()
                    ->placeholder('Pilih Petugas')
                    ->reactive()
                    ->afterStateUpdated(function ($state) {
                        $this->petugasGedung = User::find($state)?->gedung;
                        $this->updateRuanganByGedung();
                    }),
            ])
            ->statePath('formData');
    }

    public array $formData = [];

    public function mount(): void
    {
        $this->form->fill([
            'tanggalPenjadwalan' => now()->toDateString(),
        ]);
        
        // Load semua ruangan
        $this->selectedRuangan = RuangKelas::pluck('id')->toArray();
    }

    public function updateRuanganByGedung(): void
    {
        if (empty($this->petugasGedung)) {
            $this->selectedRuangan = RuangKelas::pluck('id')->toArray();
            return;
        }

        $this->selectedRuangan = RuangKelas::where('gedung', $this->petugasGedung)
            ->pluck('id')
            ->toArray();
    }

    public function selectAllRuangan(): void
    {
        if (empty($this->petugasGedung)) {
            $this->selectedRuangan = RuangKelas::pluck('id')->toArray();
        } else {
            $this->selectedRuangan = RuangKelas::where('gedung', $this->petugasGedung)
                ->pluck('id')
                ->toArray();
        }
    }

    public function deselectAllRuangan(): void
    {
        $this->selectedRuangan = [];
    }

    public function submit(): void
    {
        $formData = $this->form->getState();
        
        $tanggal = $formData['tanggalPenjadwalan'] ?? $this->tanggalPenjadwalan;
        $petugasId = $formData['petugasId'] ?? $this->petugasId;
        
        if (empty($tanggal)) {
            Notification::make()
                ->title('Error')
                ->body('Tanggal penjadwalan harus dipilih')
                ->danger()
                ->send();
            return;
        }

        if (empty($petugasId)) {
            Notification::make()
                ->title('Error')
                ->body('Petugas kebersihan harus dipilih')
                ->danger()
                ->send();
            return;
        }

        // Validasi: pastikan petugas memiliki gedung
        $petugas = User::find($petugasId);
        if (!$petugas || empty($petugas->gedung)) {
            Notification::make()
                ->title('Error')
                ->body('Petugas yang dipilih belum memiliki gedung tanggung jawab. Silakan atur gedung petugas terlebih dahulu.')
                ->danger()
                ->send();
            return;
        }

        // Filter ruangan berdasarkan gedung petugas
        $ruanganDiGedung = RuangKelas::where('gedung', $petugas->gedung)->pluck('id')->toArray();
        $selectedValid = array_intersect($this->selectedRuangan, $ruanganDiGedung);

        if (empty($selectedValid)) {
            Notification::make()
                ->title('Error')
                ->body("Tidak ada ruangan yang dipilih di Gedung {$petugas->gedung}")
                ->danger()
                ->send();
            return;
        }

        // Archive tugas lama yang tanggalnya sudah lewat
        $tasksToArchive = JadwalTugas::where('tanggal_tugas', '<', now()->toDateString())
            ->whereDoesntHave('arsip')
            ->get();

        foreach ($tasksToArchive as $task) {
            \App\Models\ArsipTugas::create([
                'jadwal_tugas_id' => $task->id
            ]);
        }

        // Buat jadwal tugas baru untuk semua ruangan yang dipilih
        $created = 0;
        foreach ($selectedValid as $ruangId) {
            JadwalTugas::create([
                'petugas_id' => $petugasId,
                'ruang_kelas_id' => $ruangId,
                'tanggal_tugas' => $tanggal,
                'status' => 'belum dibersihkan',
            ]);
            $created++;
        }

        Notification::make()
            ->title('Berhasil')
            ->body("Berhasil menjadwalkan {$created} ruangan di Gedung {$petugas->gedung} untuk tanggal " . \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y'))
            ->success()
            ->send();

        // Reset form
        $this->form->fill([
            'tanggalPenjadwalan' => now()->toDateString(),
            'petugasId' => null,
        ]);
        $this->petugasGedung = null;
        $this->selectedRuangan = RuangKelas::pluck('id')->toArray();
    }
}