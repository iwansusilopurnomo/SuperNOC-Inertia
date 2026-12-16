<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kunjungan_perusahaans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_teknisi');
            $table->string('nama_perusahaan');
            $table->string('tujuan_kunjungan');
            $table->string('pic_perusahaan');
            $table->string('keterangan_kunjungan');
            $table->date('tanggal_kunjungan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kunjungan_perusahaans');
    }
};
