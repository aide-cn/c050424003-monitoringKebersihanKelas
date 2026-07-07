<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_tugas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('petugas_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ruang_kelas_id')->constrained('ruang_kelas')->cascadeOnDelete();
            $table->date('tanggal_tugas');
            $table->enum('status', ['belum dibersihkan', 'sudah dibersihkan'])->default('belum dibersihkan');
            $table->string('foto_bukti_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_tugas');
    }
};