<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trouble_contacts', function (Blueprint $table): void {
            $table->foreignUuid('company_id')
                ->nullable()
                ->after('category')
                ->constrained('trouble_companies')
                ->nullOnDelete();

            $table->string('type')->nullable()->after('company_id');
            $table->string('contact_category')->nullable()->after('type');
            $table->string('name')->nullable()->after('contact_category');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('
                UPDATE trouble_contacts AS tc
                SET company_id = tcm.id
                FROM trouble_companies AS tcm
                WHERE tcm.category = tc.category
                  AND tcm.name = tc.company
                  AND tc.company_id IS NULL
            ');
        } else {
            DB::table('trouble_companies')->get()->each(function ($company): void {
                DB::table('trouble_contacts')
                    ->where('category', $company->category)
                    ->where('company', $company->name)
                    ->whereNull('company_id')
                    ->update(['company_id' => $company->id]);
            });
        }
    }

    public function down(): void
    {
        Schema::table('trouble_contacts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn(['name', 'contact_category', 'type']);
        });
    }
};
