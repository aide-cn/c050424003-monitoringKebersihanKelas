<?php

namespace Database\Seeders;

use App\Models\JadwalTugas;
use App\Models\RuangKelas;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@admin.ac.id',
            'password' => 'password',
            'role' => 'admin',
        ]);

        User::query()->create([
            'name' => 'Dosen',
            'email' => 'dosen@dosen.ac.id',
            'password' => 'password',
            'role' => 'dosen',
        ]);

        User::query()->create([
            'name' => 'Mahasiswa',
            'email' => 'mahasiswa@mahasiswa.ac.id',
            'password' => 'password',
            'role' => 'mahasiswa',
        ]);

        User::query()->create([
            'name' => 'Petugas Kebersihan',
            'email' => 'petugas@petugas.ac.id',
            'password' => 'password',
            'role' => 'petugas_kebersihan',
        ]);

        RuangKelas::factory(10)->create();
        JadwalTugas::factory(15)->create();
    }
}
