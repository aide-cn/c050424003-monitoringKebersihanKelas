<?php

namespace App\Filament\Resources\JadwalTugasResource\Pages;

use App\Filament\Resources\JadwalTugasResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListJadwalTugas extends ListRecords
{
    protected static string $resource = JadwalTugasResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(), // Ini baris yang memunculkan tombol Create
        ];
    }
}