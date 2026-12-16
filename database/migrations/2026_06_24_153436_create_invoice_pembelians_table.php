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
        Schema::create('invoice_pembelians', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pelanggan')->nullable();
            $table->string('alamat_pelanggan')->nullable();
            $table->string('npwp_pelanggan')->nullable();
            $table->string('item_pembelian')->nullable();
            $table->string('unit_pembelian')->nullable();
            $table->string('jumlah_pembelian')->nullable();
            $table->string('satuan_pembelian')->nullable();
            $table->string('total_pembelian')->nullable();
            $table->string('ppn_pembelian')->nullable();
            $table->string('harga_pembelian')->nullable();
            $table->string('keterangan_pembelian')->nullable();
            $table->date('tanggal_pembelian')->nullable();
            $table->date('tempo_pembelian')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_pembelians');
    }
};
