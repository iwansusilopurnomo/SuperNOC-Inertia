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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pelanggan')->nullable();
            $table->string('issue_category')->nullable();
            $table->text('issue_description')->nullable();
            $table->dateTime('time_start')->nullable();
            $table->dateTime('time_resolved')->nullable();
            $table->integer('duration')->nullable();
            $table->boolean('has_change')->default(false)->nullable();
            $table->string('type')->default('internal')->nullable(); 
            $table->json('nama_noc')->nullable();
            $table->json('nama_router')->nullable();
            $table->json('ip_router')->nullable();
            $table->json('detail_perubahan')->nullable();
            $table->text('action_repair')->nullable();
            $table->text('analysis')->nullable();
            $table->string('nama_metro')->nullable();
            $table->string('site_metro')->nullable();
            $table->string('status_report')->default('Open')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
