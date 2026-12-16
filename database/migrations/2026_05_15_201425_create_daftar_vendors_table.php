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
        Schema::create('daftar_vendors', function (Blueprint $table) {
            $table->id();
            $table->string('nama_vendor')->nullable();
            $table->string('alamat_vendor')->nullable();
            $table->string('nama_sales')->nullable();
            $table->string('telp_sales')->nullable();
            $table->string('acc_vendor')->nullable();
            $table->string('otc_vendor')->nullable();
            $table->string('payment_vendor')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daftar_vendors');
    }
};
