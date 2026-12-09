<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kehadiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->constrained('sesi_absen')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['hadir', 'izin', 'sakit', 'alfa']);
            $table->dateTime('waktu_scan')->nullable();           // kosong untuk izin, sakit, alfa
            $table->decimal('latitude', 10, 7)->nullable();       // lokasi mahasiswa saat scan
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('id_hp', 100)->nullable();             // HP yang dipakai saat scan
            $table->timestamps();

            $table->unique(['sesi_id', 'mahasiswa_id']);          // tidak ada data hadir ganda
            $table->unique(['sesi_id', 'id_hp']);                 // satu HP hanya sekali per sesi
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kehadiran');
    }
};