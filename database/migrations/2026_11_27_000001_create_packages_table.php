<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel katalog "Paket & Layanan" (halaman admin/packages). Terpisah dari
 * `paket_internet` yang dipakai langganan/tagihan, agar katalog UI ini punya
 * sumber data persisten (bukan lagi JSON mock + session).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->string('id', 20)->primary(); // mis. PKG-001
            $table->string('nama', 100);
            $table->string('kategori', 20)->default('retail');
            $table->string('siklus_tagihan', 20)->default('bulanan');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_custom')->default(false);
            $table->json('custom_pelanggan')->nullable();
            $table->decimal('download_mbps', 8, 2)->default(0);
            $table->decimal('upload_mbps', 8, 2)->default(0);
            $table->string('mikrotik_profile', 60)->nullable();
            $table->string('rate_limit', 30)->nullable();
            $table->string('ip_pool', 40)->nullable();
            $table->unsignedSmallInteger('queue_priority')->default(5);
            $table->decimal('harga', 14, 2)->default(0);
            $table->decimal('biaya_instalasi', 14, 2)->default(0);
            $table->decimal('biaya_addon', 14, 2)->default(0);
            $table->string('diskon_jenis', 10)->nullable();
            $table->decimal('diskon_value', 14, 2)->default(0);
            $table->date('diskon_berlaku_sampai')->nullable();
            $table->boolean('fup_enabled')->default(false);
            $table->decimal('fup_limit_gb', 10, 2)->nullable();
            $table->decimal('fup_throttle_rx', 8, 2)->nullable();
            $table->decimal('fup_throttle_tx', 8, 2)->nullable();
            $table->string('fup_aksi', 12)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
