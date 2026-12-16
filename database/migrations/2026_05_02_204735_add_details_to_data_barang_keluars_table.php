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
    Schema::table('data_barang_keluars', function (Blueprint $table) {
        $table->string('foto_keluar')->nullable()->after('foto_surat');
        $table->string('lokasi_keluar')->nullable()->after('foto_keluar');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
{
    Schema::table('data_barang_keluars', function (Blueprint $table) {
        $table->dropColumn(['foto_keluar', 'lokasi_keluar']);
    });
}
};
