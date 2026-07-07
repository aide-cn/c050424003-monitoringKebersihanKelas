<?php

namespace Database\Factories;

use App\Models\JadwalTugas;
use App\Models\RuangKelas;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JadwalTugas>
 */
class JadwalTugasFactory extends Factory
{
    protected $model = JadwalTugas::class;

    public function definition(): array
    {
        $petugasId = User::query()
            ->where('role', 'petugas_kebersihan')
            ->inRandomOrder()
            ->value('id');

        $ruangKelasId = RuangKelas::query()
            ->inRandomOrder()
            ->value('id');

        return [
            'petugas_id' => $petugasId,
            'ruang_kelas_id' => $ruangKelasId,
            'tanggal_tugas' => fake()->dateTimeBetween('-3 days', '+3 days')->format('Y-m-d'),
            'status' => fake()->randomElement(['belum dibersihkan', 'sudah dibersihkan']),
            'foto_bukti_path' => null,
        ];
    }
}