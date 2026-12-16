<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goods_ins', function (Blueprint $table) {
            if (! Schema::hasColumn('goods_ins', 'items')) {
                $table->json('items')->nullable()->after('sn_perangkat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('goods_ins', function (Blueprint $table) {
            if (Schema::hasColumn('goods_ins', 'items')) {
                $table->dropColumn('items');
            }
        });
    }
};
