<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Completes the canonical `tagihan` table for the Billing & Invoice screen.
 *
 * The screen previously read a JSON/session mock that carried an invoice type,
 * an admin fee, a VAT line and the operator-entered payment method. Those are
 * real business fields, so they move into the canonical invoice row instead of
 * being re-derived from free-text line items.
 *
 * Additive only: every column is nullable or defaulted, nothing is renamed and
 * `down()` drops exactly what `up()` added.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tagihan', function (Blueprint $table) {
            $table->string('tipe', 20)->default('bulanan')->after('periode');
            $table->decimal('biaya_admin', 15, 2)->default(0)->after('diskon');
            $table->decimal('ppn', 15, 2)->default(0)->after('biaya_admin');
            $table->string('metode_bayar', 20)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('tagihan', function (Blueprint $table) {
            $table->dropColumn(['tipe', 'biaya_admin', 'ppn', 'metode_bayar']);
        });
    }
};
