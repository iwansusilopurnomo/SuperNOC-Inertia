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
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pelanggan')->nullable();
            $table->string('nama_vendor')->nullable();
            $table->string('alamat_vendor')->nullable();
            $table->string('jenis_po')->nullable();
            $table->string('alamat_lastmile')->nullable();
            $table->string('kapasitas_po')->nullable();
            $table->string('payment_po')->nullable();
            $table->string('payment_vendor')->nullable();
            $table->string('rfs_po')->nullable();
            $table->string('kontrak_po')->nullable();
            $table->string('monthly_po')->nullable();
            $table->string('otc_po')->nullable();
            $table->string('otc_vendor')->nullable();
            $table->string('status_po')->nullable();
            $table->json('upload_kesanggupan')->nullable();
            $table->json('upload_po')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};
