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
        Schema::create('end_user_logs', function (Blueprint $table) {
            $table->id();
            $table->string('nama_enduser')->nullable();
            $table->string('nama_pop')->nullable();
            $table->string('nama_daerah')->nullable();
            $table->string('kendala_enduser')->nullable();
            $table->string('media_enduser')->nullable();
            $table->string('ip_enduser')->nullable();
            $table->text('detail_kendala')->nullable();
            $table->dateTime('time_start')->nullable();
            $table->dateTime('time_resolved')->nullable();
            $table->integer('duration')->nullable();
            $table->boolean('has_change')->default(false)->nullable();
            $table->string('type')->default('internal')->nullable(); 
            $table->json('nama_noc')->nullable();
            $table->json('nama_router')->nullable();
            $table->json('ip_router')->nullable();
            $table->json('detail_perubahan')->nullable();
            $table->text('detail_perbaikan')->nullable();
            $table->text('analisa_kendala')->nullable();
            $table->string('status_kendala')->default('Open')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('end_user_logs');
    }
};
