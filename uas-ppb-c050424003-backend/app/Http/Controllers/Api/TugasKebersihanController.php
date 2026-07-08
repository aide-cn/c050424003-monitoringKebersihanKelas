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

    public function exportExcel(Request $request)
    {
        $query = JadwalTugas::query()
            ->with(['petugas', 'ruangKelas', 'penilaian']);

        if ($request->user()->role === 'petugas_kebersihan') {
            $query->where('petugas_id', $request->user()->id);
        }

        // Apply filters if present
        if ($request->has('ruang_kelas_id') && $request->input('ruang_kelas_id') != '') {
            $query->where('ruang_kelas_id', $request->input('ruang_kelas_id'));
        }
        if ($request->has('petugas_id') && $request->input('petugas_id') != '') {
            $query->where('petugas_id', $request->input('petugas_id'));
        }
        if ($request->has('status') && $request->input('status') != '') {
            $query->where('status', $request->input('status'));
        }
        if ($request->has('dari_tanggal') && $request->input('dari_tanggal') != '') {
            $query->whereDate('tanggal_tugas', '>=', $request->input('dari_tanggal'));
        }
        if ($request->has('sampai_tanggal') && $request->input('sampai_tanggal') != '') {
            $query->whereDate('tanggal_tugas', '<=', $request->input('sampai_tanggal'));
        }

        $records = $query->orderBy('tanggal_tugas', 'desc')->get();

        $filename = 'rekap-jadwal-tugas-' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($records): void {
            $handle = fopen('php://output', 'w');
            // Add UTF-8 BOM to make Excel read special characters/accents correctly
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            
            fputcsv($handle, ['No', 'Petugas', 'Ruang Kelas', 'Tanggal Tugas', 'Status Kebersihan', 'Rating Dosen']);
            
            foreach ($records as $index => $record) {
                $avgRating = $record->penilaian->avg('rating');
                fputcsv($handle, [
                    $index + 1,
                    $record->petugas?->name ?? '-',
                    $record->ruangKelas?->nama_ruangan ?? '-',
                    $record->tanggal_tugas?->format('Y-m-d') ?? '-',
                    $record->status,
                    $avgRating ? number_format($avgRating, 1) . ' / 5' : 'Belum dinilai',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}