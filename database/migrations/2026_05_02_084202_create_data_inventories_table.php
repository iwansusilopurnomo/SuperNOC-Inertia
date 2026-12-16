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
        Schema::create('data_inventories', function (Blueprint $table) {
            $table->id();
            $table->string('nama_perangkat', 255);
            $table->string('kategori_perangkat', 255);
            $table->string('vendor_perangkat', 255)->nullable();
            $table->string('tipe_perangkat', 255)->nullable();
            $table->string('sn_perangkat', 255)->nullable();
            $table->string('jumlah_perangkat', 255)->nullable();
            $table->string('lokasi_perangkat', 255)->nullable();
            $table->string('tanggal_perangkat', 255)->nullable();
            $table->string('status_perangkat', 255);
            $table->string('keterangan_perangkat', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_inventories');
    }
};
