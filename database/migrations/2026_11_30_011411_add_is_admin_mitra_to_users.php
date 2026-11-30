<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Pembeda akun pemilik mitra (false) vs akun Admin Mitra yang
            // ditambahkan oleh pemilik mitra (true). Keduanya sama-sama role
            // 'mitra' dan berbagi mitra_id.
            $table->boolean('is_admin_mitra')->default(false)->after('mitra_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin_mitra');
        });
    }
};
