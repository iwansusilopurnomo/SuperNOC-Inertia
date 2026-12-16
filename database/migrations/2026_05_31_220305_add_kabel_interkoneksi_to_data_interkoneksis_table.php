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
            $table->string('kabel_interkoneksi')->nullable()->after('port_switch');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_interkoneksis', function (Blueprint $table) {
            $table->dropColumn('kabel_interkoneksi');
        });
    }
};
