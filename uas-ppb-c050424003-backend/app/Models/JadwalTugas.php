<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JadwalTugas extends Model
{
    use HasFactory;

    protected $table = 'jadwal_tugas';

    protected $fillable = [
        'petugas_id',
        'ruang_kelas_id',
        'tanggal_tugas',
        'status',
        'foto_bukti_path',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_tugas' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (JadwalTugas $jadwalTugas) {
            $today = now()->toDateString();
            $taskDate = $jadwalTugas->tanggal_tugas->toDateString();

            if ($taskDate < $today) {
                // Past date: archive it if not already archived
                if (!$jadwalTugas->arsip()->exists()) {
                    $jadwalTugas->arsip()->create();
                }
            } else {
                // Today or future date: ensure it is not archived
                $jadwalTugas->arsip()->delete();
            }
        });
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function ruangKelas(): BelongsTo
    {
        return $this->belongsTo(RuangKelas::class, 'ruang_kelas_id');
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'jadwal_tugas_id');
    }

    public function arsip(): HasOne
    {
        return $this->hasOne(ArsipTugas::class, 'jadwal_tugas_id');
    }
}