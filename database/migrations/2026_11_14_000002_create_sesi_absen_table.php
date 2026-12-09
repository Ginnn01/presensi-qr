<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_absen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->unsignedTinyInteger('pertemuan');                  // pertemuan ke-1 sampai ke-16
            $table->string('token', 64);                               // token QR yang sedang berlaku
            $table->dateTime('berlaku_sampai');                        // batas berlaku token (15 detik)
            $table->decimal('latitude', 10, 7);                        // lokasi laptop dosen
            $table->decimal('longitude', 10, 7);
            $table->unsignedSmallInteger('akurasi_meter')->nullable(); // ketepatan lokasi laptop dosen
            $table->unsignedSmallInteger('radius_meter')->default(10); // jarak absen dari laptop dosen
            $table->enum('status', ['dibuka', 'ditutup'])->default('dibuka');
            $table->dateTime('dibuka_at');
            $table->dateTime('ditutup_at')->nullable();
            $table->timestamps();

            $table->unique(['mata_kuliah_id', 'pertemuan']);           // satu pertemuan hanya satu sesi
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_absen');
    }
};