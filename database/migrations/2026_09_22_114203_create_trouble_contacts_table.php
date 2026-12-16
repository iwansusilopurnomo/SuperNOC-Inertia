<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trouble_contacts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('category', 32);
            $table->string('company')->nullable();
            $table->json('phone')->nullable();
            $table->json('email')->nullable();
            $table->json('portal_link')->nullable();
            $table->timestamps();

            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trouble_contacts');
    }
};
