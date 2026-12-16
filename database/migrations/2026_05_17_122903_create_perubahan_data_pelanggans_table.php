<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perubahan_data_pelanggans', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_form')->nullable();

            $table->string('reseller_id')->nullable()->comment('Kode reseller dari API DaftarReseller');
            $table->string('id_pelanggan_lama')->nullable()->comment('Auto-fill dari reseller_id');
            $table->string('nama_pelanggan_lama')->nullable()->comment('Auto-fill dari reseller name');
            $table->string('npwp_lama')->nullable();
            $table->text('alamat_pelanggan_lama')->nullable()->comment('Auto-fill dari reseller address');
            $table->text('alamat_instalasi_lama')->nullable();
            $table->string('pic_lama')->nullable()->comment('Auto-fill dari reseller owner_name');
            $table->string('jabatan_lama')->nullable();
            $table->string('telp_kantor_lama')->nullable();
            $table->string('ext_lama')->nullable();
            $table->string('handphone_lama')->nullable();
            $table->string('email_lama')->nullable();
            $table->string('layanan_lama')->nullable();
            $table->string('media_lama')->nullable();
            $table->string('kecepatan_lama')->nullable();
            $table->string('biaya_instalasi_lama')->nullable();
            $table->string('biaya_bulanan_lama')->nullable();

            $table->string('id_pelanggan_baru')->nullable();
            $table->string('nama_pelanggan_baru')->nullable();
            $table->string('npwp_baru')->nullable();
            $table->text('alamat_pelanggan_baru')->nullable();
            $table->text('alamat_instalasi_baru')->nullable();
            $table->string('pic_baru')->nullable();
            $table->string('jabatan_baru')->nullable();
            $table->string('telp_kantor_baru')->nullable();
            $table->string('ext_baru')->nullable();
            $table->string('handphone_baru')->nullable();
            $table->string('email_baru')->nullable();
            $table->string('layanan_baru')->nullable();
            $table->string('media_baru')->nullable();
            $table->string('kecepatan_baru')->nullable();
            $table->string('biaya_instalasi_baru')->nullable();
            $table->string('biaya_bulanan_baru')->nullable();

            $table->text('catatan_lain')->nullable();
            $table->date('tanggal_efektif')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('status')->default('pending');
            $table->json('attachments')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perubahan_data_pelanggans');
    }
};
