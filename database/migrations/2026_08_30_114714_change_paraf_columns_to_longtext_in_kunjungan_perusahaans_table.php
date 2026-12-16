<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kunjungan_perusahaans', function (Blueprint $table) {
            if (! Schema::hasColumn('kunjungan_perusahaans', 'paraf_teknisi')) {
                $table->longText('paraf_teknisi')->nullable();
            } else {
                $table->longText('paraf_teknisi')->nullable()->change();
            }

            if (! Schema::hasColumn('kunjungan_perusahaans', 'paraf_pic')) {
                $table->longText('paraf_pic')->nullable();
            } else {
                $table->longText('paraf_pic')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('kunjungan_perusahaans', function (Blueprint $table) {
            if (Schema::hasColumn('kunjungan_perusahaans', 'paraf_teknisi')) {
                $table->dropColumn('paraf_teknisi');
            }

            if (Schema::hasColumn('kunjungan_perusahaans', 'paraf_pic')) {
                $table->dropColumn('paraf_pic');
            }
        });
    }
};