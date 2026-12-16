<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trouble_companies', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('category', 32);
            $table->string('name');
            $table->timestamps();

            $table->unique(['category', 'name']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trouble_companies');
    }
};
