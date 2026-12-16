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
        Schema::create('data_center_visits', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['internal', 'external'])->default('internal');
            $table->json('pic_internal')->nullable();
            $table->json('pic_external')->nullable();
            $table->string('nama_perusahaan')->nullable();
            $table->json('upload_ktp')->nullable();
            $table->string('tujuan_kunjungan')->nullable();
            $table->string('lokasi_datacenter')->nullable();
            $table->json('nama_rack')->nullable();
            $table->date('tanggal_kunjungan')->nullable();
            $table->text('catatan_kunjungan')->nullable();
            $table->enum('status_kunjungan', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('pdf_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_center_visits');
    }
};
