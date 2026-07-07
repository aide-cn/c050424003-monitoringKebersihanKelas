<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwalkan arsip otomatis setiap hari tengah malam
Schedule::command('app:archive-tugas-lewat-tanggal')->dailyAt('00:00');
