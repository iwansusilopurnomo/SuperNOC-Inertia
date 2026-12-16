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
        Schema::create('goods_outs', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pelanggan')->nullable();
            $table->string('vendor_perangkat')->nullable();
            $table->string('jenis_perangkat')->nullable();
            $table->string('tipe_perangkat')->nullable();
            $table->string('sn_perangkat')->nullable();
            $table->date('tanggal_perangkat')->nullable();
            $table->string('dc_perangkat')->nullable();
            $table->json('rack_perangkat')->nullable();
            $table->string('sfp_perangkat')->nullable();
            $table->string('pc_perangkat')->nullable();
            $table->string('owner_perangkat')->nullable();
            $table->string('status_perangkat')->nullable();
            $table->string('deskripsi_perangkat')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goods_outs');
    }
};
