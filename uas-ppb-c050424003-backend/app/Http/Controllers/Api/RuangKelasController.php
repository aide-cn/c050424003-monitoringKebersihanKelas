<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RuangKelas;
use App\Models\JadwalTugas;
use Illuminate\Http\Request;

class RuangKelasController extends Controller
{
    public function index()
    {
        $ruang = RuangKelas::all();
        return response()->json(['data' => $ruang]);
    }

    public function show(Request $request, $id)
    {
        $ruang = RuangKelas::query()->find($id);
        if (!$ruang) {
            return response()->json(['message' => 'Ruangan tidak ditemukan'], 404);
        }

        $userId = optional($request->user())->id;

        $status = null;
        $fotoBuktiPath = null;

        // Tugas aktif = tanggal_tugas >= hari ini dan belum diarsip
        $tugasTerakhir = JadwalTugas::query()
            ->where('ruang_kelas_id', $ruang->id)
            ->where('tanggal_tugas', '>=', now()->toDateString())
            ->whereDoesntHave('arsip')
            ->orderByDesc('tanggal_tugas')
            ->first();

        if ($tugasTerakhir) {
            $status = $tugasTerakhir->status ?? null;
            $fotoBuktiPath = $tugasTerakhir->foto_bukti_path ?? null;
        }

        // Jika user adalah petugas, gunakan tugas milik petugas tersebut.
        // Ini memastikan halaman petugas selalu bisa melihat foto yang terakhir di-upload.
        if ($userId != null && optional($request->user())->role === 'petugas_kebersihan') {
            $tugasPetugas = JadwalTugas::query()
                ->where('ruang_kelas_id', $ruang->id)
                ->where('petugas_id', $userId)
                ->where('tanggal_tugas', '>=', now()->toDateString())
                ->whereDoesntHave('arsip')
                ->orderByDesc('tanggal_tugas')
                ->first();

            if ($tugasPetugas) {
                $status = $tugasPetugas->status ?? $status;
                $fotoBuktiPath = $tugasPetugas->foto_bukti_path ?? $fotoBuktiPath;
            }
        }

        // Cari rating dosen yang sudah ada (hanya jika user adalah dosen)
        $existingRating = null;
        if ($userId != null && optional($request->user())->role === 'dosen' && $tugasTerakhir) {
            $penilaian = \App\Models\Penilaian::query()
                ->where('jadwal_tugas_id', $tugasTerakhir->id)
                ->where('dosen_id', $userId)
                ->first();
            $existingRating = $penilaian?->rating;
        }

        $ruang->setAttribute('status', $status ?? $ruang->status ?? 'belum dibersihkan');
        $ruang->setAttribute('foto_bukti_path', $fotoBuktiPath);
        $ruang->setAttribute('jadwal_tugas_id', $tugasTerakhir?->id);
        $ruang->setAttribute('tanggal_tugas', $tugasTerakhir?->tanggal_tugas?->format('Y-m-d'));
        $ruang->setAttribute('existing_rating', $existingRating);

        return response()->json(['data' => $ruang]);
    }
}