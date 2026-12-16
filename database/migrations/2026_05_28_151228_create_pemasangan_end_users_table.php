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
        Schema::create('pemasangan_end_users', function (Blueprint $table) {
            $table->id();
            $table->string('nama_enduser')->nullable();
            $table->string('pop_enduser')->nullable();
            $table->string('daerah_enduser')->nullable();
            $table->string('alamat_enduser')->nullable();
            $table->string('telp_enduser')->nullable();
            $table->dateTime('active_enduser')->nullable();
            $table->dateTime('request_enduser')->nullable();
            $table->string('bulanan_enduser')->nullable();
            $table->string('pemasangan_enduser')->nullable();
            $table->string('kapasitas_enduser')->nullable();
            $table->string('username_enduser')->nullable();
            $table->string('id_enduser')->nullable();
            $table->string('media_enduser')->nullable();
            $table->string('perangkat_enduser')->nullable();
            $table->string('sn_enduser')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemasangan_end_users');
    }
};
