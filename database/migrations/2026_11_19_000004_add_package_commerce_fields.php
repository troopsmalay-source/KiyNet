<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 03: kolom komersial paket. Additive: harga existing tidak berubah,
 * kolom baru nullable/default sehingga tagihan & langganan historis aman.
 * Nilai pajak dihitung dari pajak_persen saat invoice diterbitkan;
 * invoice yang sudah terbit menyimpan total di tagihan (snapshot).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paket_internet', function (Blueprint $table) {
            $table->decimal('harga_instalasi', 15, 2)->default(0)->after('harga');
            $table->decimal('biaya_perangkat', 15, 2)->default(0)->after('harga_instalasi');
            $table->string('profile_jaringan', 100)->nullable()->after('upload_mbps');
            $table->unsignedInteger('vlan_id')->nullable()->after('profile_jaringan');
            $table->boolean('prorata')->default(false)->after('vlan_id');
            $table->decimal('pajak_persen', 5, 2)->default(0)->after('prorata');
            $table->unsignedSmallInteger('masa_aktif_hari')->default(30)->after('pajak_persen');
            $table->decimal('komisi_mitra', 15, 2)->default(0)->after('masa_aktif_hari');
            $table->boolean('is_promo')->default(false)->after('komisi_mitra');
            $table->date('promo_mulai')->nullable()->after('is_promo');
            $table->date('promo_selesai')->nullable()->after('promo_mulai');
            $table->decimal('harga_promo', 15, 2)->nullable()->after('promo_selesai');
            $table->decimal('biaya_tambahan', 15, 2)->default(0)->after('harga_promo');
            $table->decimal('denda_keterlambatan', 15, 2)->default(0)->after('biaya_tambahan');
            $table->decimal('biaya_relokasi', 15, 2)->default(0)->after('denda_keterlambatan');
        });
    }

    public function down(): void
    {
        Schema::table('paket_internet', function (Blueprint $table) {
            $table->dropColumn([
                'harga_instalasi', 'biaya_perangkat', 'profile_jaringan', 'vlan_id',
                'prorata', 'pajak_persen', 'masa_aktif_hari', 'komisi_mitra',
                'is_promo', 'promo_mulai', 'promo_selesai', 'harga_promo',
                'biaya_tambahan', 'denda_keterlambatan', 'biaya_relokasi',
            ]);
        });
    }
};
