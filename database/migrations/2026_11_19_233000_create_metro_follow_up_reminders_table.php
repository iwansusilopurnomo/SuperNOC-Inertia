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
        Schema::create('metro_follow_up_reminders', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pelanggan');
            $table->string('nama_metro');
            $table->string('id_metro')->nullable();
            $table->string('site_metro')->nullable();
            $table->string('nomor_tiket')->nullable();
            $table->text('deskripsi_kendala')->nullable();
            $table->string('status')->default('open'); // 'open', 'closed'
            $table->boolean('is_followed_up')->default(false);
            $table->timestamp('last_follow_up_at')->nullable();
            $table->string('last_follow_up_by')->nullable();
            $table->text('last_follow_up_note')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamp('next_reminder_at')->nullable();
            $table->unsignedInteger('notification_count')->default(0);
            $table->text('wa_recipients')->nullable();
            $table->unsignedInteger('interval_minutes')->default(30);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->string('closed_by')->nullable();
            $table->text('closing_notes')->nullable();
            $table->unsignedBigInteger('activity_log_id')->nullable();
            $table->string('created_by')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('is_followed_up');
            $table->index('next_reminder_at');
        });

        Schema::create('metro_follow_up_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('metro_follow_up_reminder_id')
                ->constrained('metro_follow_up_reminders')
                ->cascadeOnDelete();
            $table->string('action_type'); // notification_sent, followed_up, closed, reopened, note_added
            $table->string('user_name')->nullable();
            $table->text('notes')->nullable();
            $table->text('recipients')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metro_follow_up_logs');
        Schema::dropIfExists('metro_follow_up_reminders');
    }
};

