<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links the operator-facing router record (`routers`) to the RADIUS projection
 * record (`nas_devices`) so one admin form feeds both.
 *
 * Additive only: no existing column is changed. The RADIUS shared secret lives
 * encrypted next to the NAS it belongs to; the legacy column
 * `radius_secret_reference` stays for installations that read secrets from an
 * external store.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nas_devices', function (Blueprint $table) {
            $table->foreignId('router_id')->nullable()->after('id')->constrained('routers')->nullOnDelete();
            $table->text('radius_secret_encrypted')->nullable()->after('radius_secret_reference');
            $table->timestamp('radius_secret_rotated_at')->nullable()->after('radius_secret_encrypted');
        });

        Schema::table('routers', function (Blueprint $table) {
            $table->string('radius_nas_identifier', 120)->nullable()->after('identity');
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn('radius_nas_identifier');
        });

        Schema::table('nas_devices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('router_id');
            $table->dropColumn(['radius_secret_encrypted', 'radius_secret_rotated_at']);
        });
    }
};
