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
        Schema::create('data_interkoneksis', function (Blueprint $table) {
            $table->id();
            $table->string('label_interkoneksi');
            $table->string('tenant_interkoneksi');
            $table->string('dest_interkoneksi');
            $table->enum('arah_interkoneksi', ['rack', 'otb', 'mmr'])->nullable();
            $table->foreignId('tujuan_interkoneksi')->nullable()->constrained('data_o_t_b_s')->nullOnDelete();
            $table->string('port_otb')->nullable();
            $table->string('port_switch')->nullable();
            $table->string('kapasitas_interkoneksi')->nullable();
            $table->string('status_interkoneksi')->nullable();
            $table->text('keterangan_interkoneksi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_interkoneksis');
    }
};
