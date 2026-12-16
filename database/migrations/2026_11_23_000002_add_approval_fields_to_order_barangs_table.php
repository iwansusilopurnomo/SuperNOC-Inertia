<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_barangs', function (Blueprint $table) {
            $table->string('departemen')->nullable()->after('nama_pembuat');
            $table->string('lokasi')->nullable()->after('departemen');
            $table->string('status_approval')->default('pending')->after('grand_total');
            $table->json('approval_data')->nullable()->after('status_approval');
            $table->timestamp('approved_at')->nullable()->after('approval_data');
            $table->timestamp('rejected_at')->nullable()->after('approved_at');
            $table->text('rejection_note')->nullable()->after('rejected_at');
        });
    }

    public function down(): void
    {
        Schema::table('order_barangs', function (Blueprint $table) {
            $table->dropColumn([
                'departemen',
                'lokasi',
                'status_approval',
                'approval_data',
                'approved_at',
                'rejected_at',
                'rejection_note',
            ]);
        });
    }
};

