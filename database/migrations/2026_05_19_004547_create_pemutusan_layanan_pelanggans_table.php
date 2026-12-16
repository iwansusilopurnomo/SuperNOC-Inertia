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
        Schema::create('pemutusan_layanan_pelanggans', function (Blueprint $table) {
            $table->id();
            $table->string('no_surat');
            $table->string('tempat_surat')->default('Sukoharjo');
            $table->date('tanggal_surat');
            $table->string('hal')->default('Permohonan Pemutusan Layanan');
            $table->foreignId('vendor_tujuan_id')
                  ->constrained('daftar_vendors')
                  ->restrictOnDelete();
            $table->string('nama_pemohon')->default('Bravo Drajat Niti Totowibowo');
            $table->string('jabatan_pemohon')->default('Direktur');
            $table->string('perusahaan_pemohon')->default('PT. Global Media Data Prima');
            $table->text('alamat_pemohon');
            $table->string('telp_pemohon')->default('027-15723699');
            $table->foreignId('vendor_layanan_id')
                  ->constrained('daftar_vendors')
                  ->restrictOnDelete();
            $table->string('jenis_layanan');
            $table->string('kecepatan');
            $table->text('lokasi_pemasangan');
            $table->date('tanggal_terminate');
            $table->string('alasan');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemutusan_layanan_pelanggans');
    }
};
