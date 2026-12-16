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
        Schema::table('pemutusan_layanan_pelanggans', function (Blueprint $table) {
            $table->string('sid_pelanggan')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pemutusan_layanan_pelanggans', function (Blueprint $table) {
            $table->string('sid_pelanggan')->nullable()->change();
        });
    }
};
