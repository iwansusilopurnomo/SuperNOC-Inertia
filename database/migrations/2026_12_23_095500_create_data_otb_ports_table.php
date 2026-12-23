<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_otb_ports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_o_t_b_id')->constrained('data_o_t_b_s')->cascadeOnDelete();
            $table->unsignedInteger('port_number');
            $table->string('deskripsi')->nullable();
            $table->string('status', 32)->default('terpakai');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['data_o_t_b_id', 'port_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_otb_ports');
    }
};
