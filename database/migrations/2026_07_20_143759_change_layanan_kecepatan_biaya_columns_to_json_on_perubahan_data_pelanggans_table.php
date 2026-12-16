<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Helper function to convert string to JSON array if not already JSON array
        $columns = [
            'layanan_lama',
            'kecepatan_lama',
            'biaya_instalasi_lama',
            'biaya_bulanan_lama',
            'layanan_baru',
            'kecepatan_baru',
            'biaya_instalasi_baru',
            'biaya_bulanan_baru',
        ];

        foreach ($columns as $column) {
            // Update existing string values to JSON arrays
            DB::table('perubahan_data_pelanggans')
                ->whereNotNull($column)
                ->where($column, '!=', '[]')
                ->where(function ($query) use ($column) {
                    $query->where($column, 'NOT LIKE', '[%]')
                        ->orWhere($column, 'NOT LIKE', '%]');
                })
                ->update([$column => DB::raw('JSON_ARRAY(' . $column . ')')]);
        }

        // Now change column types to JSON
        Schema::table('perubahan_data_pelanggans', function (Blueprint $table) {
            $table->json('layanan_lama')->nullable()->change();
            $table->json('kecepatan_lama')->nullable()->change();
            $table->json('biaya_instalasi_lama')->nullable()->change();
            $table->json('biaya_bulanan_lama')->nullable()->change();
            $table->json('layanan_baru')->nullable()->change();
            $table->json('kecepatan_baru')->nullable()->change();
            $table->json('biaya_instalasi_baru')->nullable()->change();
            $table->json('biaya_bulanan_baru')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert column types to string
        Schema::table('perubahan_data_pelanggans', function (Blueprint $table) {
            $table->string('layanan_lama')->nullable()->change();
            $table->string('kecepatan_lama')->nullable()->change();
            $table->string('biaya_instalasi_lama')->nullable()->change();
            $table->string('biaya_bulanan_lama')->nullable()->change();
            $table->string('layanan_baru')->nullable()->change();
            $table->string('kecepatan_baru')->nullable()->change();
            $table->string('biaya_instalasi_baru')->nullable()->change();
            $table->string('biaya_bulanan_baru')->nullable()->change();
        });
    }
};
