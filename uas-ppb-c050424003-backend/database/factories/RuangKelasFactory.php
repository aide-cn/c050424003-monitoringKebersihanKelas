<?php

namespace Database\Factories;

use App\Models\RuangKelas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RuangKelas>
 */
class RuangKelasFactory extends Factory
{
    protected $model = RuangKelas::class;

    public function definition(): array
    {
        $prefixes = [
            'Ruang Teori',
            'Lab Komputer',
            'Laboratorium',
            'Ruang Diskusi',
            'Studio',
            'Ruang Praktik',
        ];

        $suffixes = array_merge(range(1, 20), range('A', 'Z'));

        return [
            'nama_ruangan' => fake()->randomElement($prefixes) . ' ' . fake()->randomElement($suffixes),
            'gedung' => fake()->randomElement(['Gedung A', 'Gedung B', 'Gedung C']),
        ];
    }
}