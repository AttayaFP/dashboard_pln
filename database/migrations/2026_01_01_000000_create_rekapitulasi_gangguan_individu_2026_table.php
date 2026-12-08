<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rekapitulasi_gangguan_individu_2026')) {
            return;
        }

        Schema::create('rekapitulasi_gangguan_individu_2026', function (Blueprint $table) {
            $table->unsignedInteger('no')->primary();
            $table->string('posko', 50)->nullable()->index();
            $table->string('no_lapor', 30)->unique();
            $table->dateTime('tgl_jam_lapor')->nullable()->index();
            $table->dateTime('tgl_jam_datang')->nullable();
            $table->dateTime('tgl_jam_nyala')->nullable();
            $table->string('durasi_response_time', 30)->nullable();
            $table->string('durasi_recovery_time', 30)->nullable();
            $table->string('durasi_penugasan_regu', 30)->nullable();
            $table->string('durasi_perjalanan_regu', 30)->nullable();
            $table->integer('jarak_closing_m')->nullable();
            $table->string('dispatch_oleh', 30)->nullable()->index();
            $table->string('idpel_no_meter', 30)->nullable()->index();
            $table->string('nama_pelapor', 100)->nullable();
            $table->string('alamat_pelapor', 255)->nullable();
            $table->string('no_telp_pelapor', 30)->nullable();
            $table->text('keterangan_pelapor')->nullable();
            $table->string('sumber_lapor', 50)->nullable()->index();
            $table->string('diselesaikan_oleh', 50)->nullable();
            $table->string('status', 50)->nullable()->index();
            $table->string('referensi_marking', 30)->nullable()->index();
            $table->string('kode_gangguan', 20)->nullable();
            $table->string('jenis_gangguan', 100)->nullable()->index();
            $table->string('penyebab', 100)->nullable();
            $table->string('tindakan', 100)->nullable();
            $table->text('keterangan_batal')->nullable();
            $table->string('batal_oleh', 50)->nullable();
            $table->string('keterangan_marking', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekapitulasi_gangguan_individu_2026');
    }
};
