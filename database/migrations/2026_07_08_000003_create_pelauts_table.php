<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelauts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('wilayah_id')->constrained('wilayahs')->cascadeOnDelete();
            $table->string('nama_lengkap');
            $table->string('nik', 16)->unique();
            $table->string('nomor_buku_pelaut')->unique();
            $table->date('tanggal_lahir');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->text('alamat');
            $table->string('keahlian')->nullable();
            $table->enum('status_kerja', ['aktif', 'tidak_aktif', 'mencari_kerja', 'kontrak'])->default('mencari_kerja');
            $table->enum('status_verifikasi', ['pending', 'valid', 'ditolak', 'perlu_perbaikan'])->default('pending');
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelauts');
    }
};
