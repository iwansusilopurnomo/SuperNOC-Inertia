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
        Schema::create('kwitansis', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kwitansi')->nullable();
            $table->string('telah_terima_dari');
            $table->decimal('nominal_uang', 15, 2);
            $table->text('terbilang')->nullable();
            $table->text('untuk_pembayaran');
            $table->date('tanggal')->nullable();
            $table->string('tempat')->default('Sukoharjo');
            $table->string('penandatangan')->default('Finance');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kwitansis');
    }
};
