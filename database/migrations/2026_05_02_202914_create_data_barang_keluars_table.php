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
    Schema::create('data_barang_keluars', function (Blueprint $table) {
        $table->id();
        $table->foreignId('data_inventory_id')->constrained()->cascadeOnDelete();
        $table->integer('jumlah_keluar');
        $table->date('tanggal_keluar');
        $table->text('keterangan_keluar')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_barang_keluars');
    }
};
