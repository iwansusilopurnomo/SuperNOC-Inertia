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
        Schema::create('emails', function (Blueprint $table) {
            $table->id();
            $table->string('nama_metro');
            $table->string('id_metro')->nullable();
            $table->string('nama_pelanggan')->nullable();
            $table->foreignId('daftar_metro_id')->nullable()->constrained('daftar_metros')->nullOnDelete();
            $table->string('email_penerima');
            $table->json('cc_email')->nullable();
            $table->string('judul_email');
            $table->longText('deskripsi_email')->nullable();
            $table->longText('signature')->nullable();
            $table->json('lampiran')->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emails');
    }
};

