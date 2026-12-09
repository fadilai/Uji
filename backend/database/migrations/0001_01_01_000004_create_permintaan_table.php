<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->string('judul')->index();
            $table->string('jenis', 40)->index();
            $table->text('deskripsi');
            $table->date('target_tanggal')->nullable();
            $table->string('prioritas', 20)->nullable()->index();
            $table->string('status', 30)->index();
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('perangkat_daerah_id')
                ->constrained('perangkat_daerah')
                ->restrictOnDelete();
            $table->foreignId('pemohon_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('developer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan');
    }
};
