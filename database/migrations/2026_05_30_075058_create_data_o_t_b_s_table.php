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
        Schema::create('data_o_t_b_s', function (Blueprint $table) {
            $table->id();
            $table->string('nama_rack')->nullable();
            $table->string('nama_otb')->nullable();
            $table->string('kapasitas_otb')->nullable();
            $table->string('terpakai_otb')->nullable();
            $table->string('sisa_otb')->nullable();
            $table->string('kabel_otb')->nullable();
            $table->string('lokasi_otb')->nullable();
            $table->string('vendor_perangkat')->nullable();
            $table->string('jenis_perangkat')->nullable();
            $table->string('tipe_perangkat')->nullable();
            $table->string('sn_perangkat')->nullable();
            $table->date('tanggal_perangkat')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_o_t_b_s');
    }
};
