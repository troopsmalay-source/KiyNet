<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Area coverage cabang: daftar wilayah yang dilayani satu cabang, dipakai
 * halaman Data Cabang / Area (menu Fase 02 A). Additive dan reversible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cabang', function (Blueprint $table) {
            $table->text('area_coverage')->nullable()->after('alamat');
        });
    }

    public function down(): void
    {
        Schema::table('cabang', function (Blueprint $table) {
            $table->dropColumn('area_coverage');
        });
    }
};
