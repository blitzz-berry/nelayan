<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumens', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable'); // documentable_id + documentable_type
            $table->string('jenis_dokumen');
            $table->string('nama_file');
            $table->string('path_file');
            $table->enum('status_dokumen', ['pending', 'valid', 'ditolak'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumens');
    }
};
