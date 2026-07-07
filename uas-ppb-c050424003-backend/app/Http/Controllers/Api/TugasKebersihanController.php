<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JadwalTugas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TugasKebersihanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $jadwalTugas = JadwalTugas::query()
            ->with(['ruangKelas'])
            ->where('petugas_id', $request->user()->id)
            ->where('tanggal_tugas', '>=', now()->toDateString())
            ->whereDoesntHave('arsip')
            ->orderBy('tanggal_tugas')
            ->get();

        return response()->json([
            'message' => 'Daftar jadwal tugas berhasil diambil.',
            'data' => $jadwalTugas,
        ]);
    }

    // TAMBAHKAN FUNGSI INI AGAR FLUTTER BISA MEMUAT DETAIL
    public function show(Request $request, $id): JsonResponse
    {
        $tugas = JadwalTugas::query()
            ->with(['ruangKelas'])
            ->where('id', $id)
            ->where('petugas_id', $request->user()->id)
            ->first();

        if (!$tugas) {
            return response()->json(['message' => 'Tugas tidak ditemukan'], 404);
        }

        return response()->json([
            'message' => 'Detail tugas berhasil diambil.',
            'data' => $tugas,
        ]);
    }

    public function updateStatus(Request $request): JsonResponse
    {
        if (!$request->hasFile('foto_bukti')) {
            return response()->json(['message' => 'File foto_bukti tidak ditemukan di request'], 400);
        }

        $validated = $request->validate([
            'jadwal_tugas_id' => ['required', 'integer', 'exists:jadwal_tugas,id'],
            'foto_bukti' => ['required', 'image', 'max:4096'],
        ]);

        $jadwalTugas = JadwalTugas::query()
            ->whereKey($validated['jadwal_tugas_id'])
            ->where('petugas_id', $request->user()->id)
            ->firstOrFail();

        $fotoBuktiPath = $request->file('foto_bukti')->store('foto-bukti-kebersihan', 'public');

        $jadwalTugas->update([
            'status' => 'sudah dibersihkan',
            'foto_bukti_path' => $fotoBuktiPath,
        ]);

        return response()->json([
            'message' => 'Status jadwal berhasil diperbarui.',
            'data' => $jadwalTugas->fresh(['ruangKelas']),
        ]);
    }
}