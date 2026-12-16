<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_messages')) {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                if (Schema::hasColumn('whatsapp_messages', 'created_at')) {
                    $table->index('created_at', 'idx_wa_messages_created_at');
                }
                if (Schema::hasColumn('whatsapp_messages', 'device_id')) {
                    $table->index('device_id', 'idx_wa_messages_device_id');
                }
            });
        }

        if (Schema::hasTable('activity_logs')) {
            Schema::table('activity_logs', function (Blueprint $table) {
                if (Schema::hasColumn('activity_logs', 'time_start')) {
                    $table->index('time_start', 'idx_activity_logs_time_start');
                }
                if (Schema::hasColumn('activity_logs', 'status_report')) {
                    $table->index('status_report', 'idx_activity_logs_status_report');
                }
                if (Schema::hasColumn('activity_logs', 'nama_metro')) {
                    $table->index('nama_metro', 'idx_activity_logs_nama_metro');
                }
                if (Schema::hasColumn('activity_logs', 'created_at')) {
                    $table->index('created_at', 'idx_activity_logs_created_at');
                }
            });
        }

        if (Schema::hasTable('end_user_logs')) {
            Schema::table('end_user_logs', function (Blueprint $table) {
                if (Schema::hasColumn('end_user_logs', 'time_start')) {
                    $table->index('time_start', 'idx_end_user_logs_time_start');
                }
                if (Schema::hasColumn('end_user_logs', 'status_kendala')) {
                    $table->index('status_kendala', 'idx_end_user_logs_status_kendala');
                }
                if (Schema::hasColumn('end_user_logs', 'created_at')) {
                    $table->index('created_at', 'idx_end_user_logs_created_at');
                }
            });
        }

        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                if (Schema::hasColumn('purchase_orders', 'status_po')) {
                    $table->index('status_po', 'idx_purchase_orders_status_po');
                }
                if (Schema::hasColumn('purchase_orders', 'created_at')) {
                    $table->index('created_at', 'idx_purchase_orders_created_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('whatsapp_messages')) {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                $table->dropIndex('idx_wa_messages_created_at');
                $table->dropIndex('idx_wa_messages_device_id');
            });
        }

        if (Schema::hasTable('activity_logs')) {
            Schema::table('activity_logs', function (Blueprint $table) {
                $table->dropIndex('idx_activity_logs_time_start');
                $table->dropIndex('idx_activity_logs_status_report');
                $table->dropIndex('idx_activity_logs_nama_metro');
                $table->dropIndex('idx_activity_logs_created_at');
            });
        }

        if (Schema::hasTable('end_user_logs')) {
            Schema::table('end_user_logs', function (Blueprint $table) {
                $table->dropIndex('idx_end_user_logs_time_start');
                $table->dropIndex('idx_end_user_logs_status_kendala');
                $table->dropIndex('idx_end_user_logs_created_at');
            });
        }

        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->dropIndex('idx_purchase_orders_status_po');
                $table->dropIndex('idx_purchase_orders_created_at');
            });
        }
    }
};
