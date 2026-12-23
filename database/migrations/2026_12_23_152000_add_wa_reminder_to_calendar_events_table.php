<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->boolean('send_wa_reminder')->default(false)->after('description');
            $table->json('wa_recipients')->nullable()->after('send_wa_reminder');
            $table->timestamp('reminder_sent_at')->nullable()->after('wa_recipients');
        });
    }

    public function down(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->dropColumn(['send_wa_reminder', 'wa_recipients', 'reminder_sent_at']);
        });
    }
};
