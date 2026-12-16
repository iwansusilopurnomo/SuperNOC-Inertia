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
        Schema::table('invoice_pembelians', function (Blueprint $table) {
            $table->string('status_pembayaran')->default('UNPAID');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_pembelians', function (Blueprint $table) {
            $table->dropColumn('status_pembayaran');
        });
    }
};
