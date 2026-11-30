<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `invoice` cukup jadi artefak dokumen (nomor, tanggal terbit, file PDF,
 * status). Nilai uang dan item sudah ada di `tagihan`/`tagihan_detail`; kolom
 * snapshot hanya menduplikasi data yang bisa basi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice', function (Blueprint $table) {
            $table->dropColumn('snapshot_data');
        });
    }

    public function down(): void
    {
        Schema::table('invoice', function (Blueprint $table) {
            $table->json('snapshot_data')->nullable();
        });
    }
};
