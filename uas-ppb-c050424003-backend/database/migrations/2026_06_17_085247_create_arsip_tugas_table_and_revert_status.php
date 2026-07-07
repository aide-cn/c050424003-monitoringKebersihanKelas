<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create the `arsip_tugas` table
        Schema::create('arsip_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_tugas_id')->unique()->constrained('jadwal_tugas')->cascadeOnDelete();
            $table->timestamps();
        });

        // 2. Transfer existing 'arsip' statuses
        $archivedTasks = DB::table('jadwal_tugas')->where('status', 'arsip')->get();
        foreach ($archivedTasks as $task) {
            // Determine the restored status (if photo proof exists, it was cleaned)
            $restoredStatus = !empty($task->foto_bukti_path) ? 'sudah dibersihkan' : 'belum dibersihkan';
            
            // Insert into arsip_tugas
            DB::table('arsip_tugas')->insert([
                'jadwal_tugas_id' => $task->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Update status in jadwal_tugas to the restored status
            DB::table('jadwal_tugas')->where('id', $task->id)->update([
                'status' => $restoredStatus
            ]);
        }

        // 3. Change enum status column to remove 'arsip'
        Schema::table('jadwal_tugas', function (Blueprint $table) {
            $table->enum('status', ['belum dibersihkan', 'sudah dibersihkan'])->default('belum dibersihkan')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Change enum status back to allow 'arsip'
        Schema::table('jadwal_tugas', function (Blueprint $table) {
            $table->enum('status', ['belum dibersihkan', 'sudah dibersihkan', 'arsip'])->default('belum dibersihkan')->change();
        });

        // 2. Revert the archived records back to 'arsip' status in jadwal_tugas
        $archivedIds = DB::table('arsip_tugas')->pluck('jadwal_tugas_id');
        DB::table('jadwal_tugas')->whereIn('id', $archivedIds)->update(['status' => 'arsip']);

        // 3. Drop the table
        Schema::dropIfExists('arsip_tugas');
    }
};

