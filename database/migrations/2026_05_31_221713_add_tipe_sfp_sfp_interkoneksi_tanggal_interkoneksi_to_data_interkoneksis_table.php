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
        Schema::table('data_interkoneksis', function (Blueprint $table) {
            $table->string('tipe_sfp')->nullable()->after('kabel_interkoneksi');
            $table->string('sfp_interkoneksi')->nullable()->after('tipe_sfp');
            $table->date('tanggal_interkoneksi')->nullable()->after('sfp_interkoneksi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_interkoneksis', function (Blueprint $table) {
            $table->dropColumn(['tipe_sfp', 'sfp_interkoneksi', 'tanggal_interkoneksi']);
        });
    }
};
