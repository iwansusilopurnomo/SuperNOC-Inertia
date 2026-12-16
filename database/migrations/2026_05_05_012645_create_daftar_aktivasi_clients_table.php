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
        Schema::create('daftar_aktivasi_clients', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pelanggan');
            $table->string('nama_layanan');
            $table->string('kapasitas_layanan');
            $table->string('vlan_id');
            $table->string('nama_metro')->nullable();
            $table->string('site_metro')->nullable();
            $table->string('kapasitas_metro')->nullable();
            $table->boolean('use_firewall_drop_port_scan')->default(false);
            $table->string('screenshot_drop_port_scan')->nullable();
            $table->boolean('use_mac_telnet_config')->default(false);
            $table->string('screenshot_mac_telnet')->nullable();
            $table->boolean('use_ip_service')->default(false);
            $table->string('ip_service')->nullable();
            $table->string('screenshot_ip_service')->nullable();
            $table->boolean('use_backup_router')->default(false);
            $table->string('screenshot_backup_router')->nullable();
            $table->boolean('use_port_knocking')->default(false);
            $table->string('screenshot_port_knocking')->nullable();
            $table->string('port_knocking')->nullable();
            $table->boolean('use_romon')->default(false);
            $table->string('router_gateway_romon')->nullable();
            $table->string('password_romon')->nullable();
            $table->string('username_router')->nullable();
            $table->string('password_router')->nullable();
            $table->string('username_mrtg')->nullable();
            $table->string('password_mrtg')->nullable();
            $table->string('screenshot_monitoring')->nullable();
            $table->text('keterangan_lainnya')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daftar_aktivasi_clients');
    }
};
