<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_pembelians', function (Blueprint $table) {
            $table->string('pakai_ppn')->default('0')->after('harga_pembelian');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_pembelians', function (Blueprint $table) {
            $table->dropColumn('pakai_ppn');
        });
    }
};