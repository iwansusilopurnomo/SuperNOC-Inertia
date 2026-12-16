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
        Schema::create('daftar_metros', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pelanggan');
            $table->string('nama_metro')->nullable();
            $table->string('site_metro')->nullable();
            $table->string('kapasitas_metro')->nullable();
            $table->string('id_metro')->nullable();
            $table->string('alamat_terminate')->nullable();
            $table->string('alamat_originate')->nullable();
            $table->dateTime('aktivasi_metro')->nullable();
            $table->string('nama_sales')->nullable();
            $table->string('status_metro')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daftar_metros');
    }
};
