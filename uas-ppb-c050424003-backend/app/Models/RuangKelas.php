<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RuangKelas extends Model
{
    use HasFactory;

    protected $table = 'ruang_kelas';

    protected $fillable = [
        'nama_ruangan',
        'gedung',
    ];

    public function jadwalTugas(): HasMany
    {
        return $this->hasMany(JadwalTugas::class, 'ruang_kelas_id');
    }
}