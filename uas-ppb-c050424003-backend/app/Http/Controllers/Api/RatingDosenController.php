<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Penilaian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RatingDosenController extends Controller
{
    /**
     * Simpan rating dosen ke tabel penilaian.
     *
     * Request body:
     * - jadwal_tugas_id (int)
     * - rating (int 1..5)
     *
     * Note: dosen diambil dari user login.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jadwal_tugas_id' => ['required', 'integer'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        // Anggap user yang login adalah dosen
        $dosenId = $request->user()->id;

        $jadwalTugasId = (int) $validated['jadwal_tugas_id'];
        $rating = (int) $validated['rating'];

        // Guard tambahan: pastikan jadwal_tugas_id ada sebelum insert/update penilaian
        // Jika tidak, foreign key di tabel penilaian akan gagal (500).
        // (Log akan tetap menunjukkan penyebab sebenarnya.)
        $existsJadwal = \App\Models\JadwalTugas::query()
            ->whereKey($jadwalTugasId)
            ->exists();

        if (!$existsJadwal) {
            return response()->json([
                'message' => 'jadwal_tugas_id tidak ditemukan',
                'jadwal_tugas_id' => $jadwalTugasId,
            ], 422);
        }

        // Upsert: kalau sudah pernah menilai untuk jadwal_tugas_id & dosen_id, update; kalau belum insert.
        $penilaian = Penilaian::query()
            ->where('jadwal_tugas_id', $jadwalTugasId)
            ->where('dosen_id', $dosenId)
            ->first();

        if ($penilaian) {
            $penilaian->update(['rating' => $rating]);
        } else {
            // Pastikan jadwal_tugas_id yang dikirim benar-benar miliki row di tabel jadwal_tugas
            // (ini penting karena penilaian punya foreign key constraint)
            $penilaian = Penilaian::query()->create([
                'jadwal_tugas_id' => $jadwalTugasId,
                'dosen_id' => $dosenId,
                'rating' => $rating,
            ]);
        }

        return response()->json([
            'message' => 'Rating berhasil disimpan.',
            'data' => $penilaian,
        ]);
    }
}

