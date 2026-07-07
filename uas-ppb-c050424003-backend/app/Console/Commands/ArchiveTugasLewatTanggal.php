<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ArchiveTugasLewatTanggal extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:archive-tugas-lewat-tanggal';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Arsipkan otomatis semua jadwal tugas yang tanggalnya sudah lewat';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tasksToArchive = \App\Models\JadwalTugas::query()
            ->where('tanggal_tugas', '<', now()->toDateString())
            ->whereDoesntHave('arsip')
            ->get();

        $inserted = 0;
        foreach ($tasksToArchive as $task) {
            \App\Models\ArsipTugas::create([
                'jadwal_tugas_id' => $task->id
            ]);
            $inserted++;
        }

        $this->info("Berhasil mengarsipkan {$inserted} jadwal tugas yang sudah lewat tanggal.");

        return 0;
    }
}
