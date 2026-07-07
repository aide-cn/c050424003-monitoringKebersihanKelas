<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArsipTugas extends Model
{
    use HasFactory;

    protected $table = 'arsip_tugas';

    protected $fillable = [
        'jadwal_tugas_id',
    ];

    public function jadwalTugas(): BelongsTo
    {
        return $this->belongsTo(JadwalTugas::class, 'jadwal_tugas_id');
    }
}
