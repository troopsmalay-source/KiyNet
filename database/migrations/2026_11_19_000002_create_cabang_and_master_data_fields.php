<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master data fase 02: cabang, kolom tambahan mitra, kolom tambahan pelanggan.
 * Additive saja (tidak ada drop/rename kolom lama), reversible.
 *
 * Domain status mitra & pelanggan diperluas: PostgreSQL memakai ALTER TYPE +
 * CHECK constraint, driver lain (SQLite/MySQL) memakai rebuild kolom Laravel.
 * Nilai lama tetap diterima sebagai alias agar data/fixture lama tidak gagal;
 * aplikasi menulis nilai kanonis (dinormalisasi di model Pelanggan).
 */
return new class extends Migration
{
    /** @var list<string> */
    private const MITRA_STATUS = ['pending', 'aktif', 'suspended', 'nonaktif'];

    /** @var list<string> */
    private const PELANGGAN_STATUS = [
        'lead', 'pending_pemasangan', 'survey', 'instalasi', 'active',
        'suspend', 'isolated', 'terminated', 'expired', 'relokasi',
        'aktif', 'isolir', 'calon', 'nonaktif',
    ];

    /** @var list<string> */
    private const PELANGGAN_STATUS_LEGACY = ['calon', 'aktif', 'isolir', 'nonaktif'];

    /** @var list<string> */
    private const MITRA_STATUS_LEGACY = ['aktif', 'nonaktif'];

    public function up(): void
    {
        Schema::create('cabang', function (Blueprint $table) {
            $table->id();
            $table->string('kode_cabang', 30)->unique();
            $table->string('nama_cabang', 150);
            $table->text('alamat')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->foreignId('admin_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('mitra', function (Blueprint $table) {
            $table->foreignId('cabang_id')->nullable()->after('id')->constrained('cabang')->nullOnDelete();
            $table->string('area', 150)->nullable()->after('alamat');
            $table->decimal('komisi_persen', 5, 2)->default(0)->after('area');
            $table->enum('sistem_komisi', ['persen', 'flat'])->default('persen')->after('komisi_persen');
            $table->decimal('saldo_komisi', 15, 2)->default(0)->after('sistem_komisi');
            $table->string('rekening_bank', 60)->nullable()->after('saldo_komisi');
            $table->string('rekening_nomor', 60)->nullable()->after('rekening_bank');
            $table->string('rekening_nama', 120)->nullable()->after('rekening_nomor');
        });

        $this->applyStatusDomain('mitra', self::MITRA_STATUS, 'aktif');

        Schema::table('pelanggan', function (Blueprint $table) {
            $table->foreignId('cabang_id')->nullable()->after('mitra_id')->constrained('cabang')->nullOnDelete();
            $table->string('whatsapp', 25)->nullable()->after('no_hp');
            $table->string('username', 60)->nullable()->unique()->after('whatsapp');
            $table->text('password_encrypted')->nullable()->after('username');
            $table->string('mac_address', 30)->nullable()->after('password_encrypted');
            $table->date('tanggal_pemasangan')->nullable()->after('mac_address');
            $table->unsignedTinyInteger('tanggal_billing')->nullable()->after('tanggal_pemasangan');
            $table->foreignId('teknisi_id')->nullable()->after('tanggal_billing')->constrained('users')->nullOnDelete();
        });

        // Domain dilonggarkan dulu (menerima nilai lama + baru), baru data lama
        // dipetakan ke nilai kanonis. Alias lama tetap diterima agar fixture /
        // penulisan mentah yang belum dinormalisasi tidak gagal.
        $this->applyStatusDomain('pelanggan', self::PELANGGAN_STATUS, 'lead');

        DB::table('pelanggan')->where('status', 'calon')->update(['status' => 'lead']);
        DB::table('pelanggan')->where('status', 'aktif')->update(['status' => 'active']);
        DB::table('pelanggan')->where('status', 'isolir')->update(['status' => 'isolated']);
        DB::table('pelanggan')->where('status', 'nonaktif')->update(['status' => 'terminated']);
    }

    public function down(): void
    {
        // Longgarkan domain dulu supaya data bisa dipetakan kembali.
        $this->applyStatusDomain('pelanggan', self::PELANGGAN_STATUS, 'lead');

        DB::table('pelanggan')->whereIn('status', ['lead', 'pending_pemasangan', 'survey', 'instalasi'])->update(['status' => 'calon']);
        DB::table('pelanggan')->where('status', 'active')->update(['status' => 'aktif']);
        DB::table('pelanggan')->whereIn('status', ['isolated', 'suspend'])->update(['status' => 'isolir']);
        DB::table('pelanggan')->whereIn('status', ['terminated', 'expired', 'relokasi'])->update(['status' => 'nonaktif']);

        $this->applyStatusDomain('pelanggan', self::PELANGGAN_STATUS_LEGACY, 'calon');

        Schema::table('pelanggan', function (Blueprint $table) {
            $table->dropForeign(['teknisi_id']);
            $table->dropForeign(['cabang_id']);
            $table->dropColumn(['cabang_id', 'whatsapp', 'username', 'password_encrypted', 'mac_address', 'tanggal_pemasangan', 'tanggal_billing', 'teknisi_id']);
        });

        DB::table('mitra')->whereIn('status', ['pending', 'suspended'])->update(['status' => 'aktif']);

        $this->applyStatusDomain('mitra', self::MITRA_STATUS_LEGACY, 'aktif');

        Schema::table('mitra', function (Blueprint $table) {
            $table->dropForeign(['cabang_id']);
            $table->dropColumn(['cabang_id', 'area', 'komisi_persen', 'sistem_komisi', 'saldo_komisi', 'rekening_bank', 'rekening_nomor', 'rekening_nama']);
        });

        Schema::dropIfExists('cabang');
    }

    /**
     * Terapkan domain nilai kolom status. PostgreSQL butuh ALTER TYPE + CHECK
     * constraint; driver lain memakai rebuild kolom bawaan Laravel.
     *
     * @param  list<string>  $values
     */
    private function applyStatusDomain(string $table, array $values, string $default): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $constraint = $table.'_status_check';
            $allowed = implode(',', array_map(fn (string $value) => "'".$value."'", $values));

            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$constraint}");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN status TYPE text");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN status SET DEFAULT '{$default}'");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$constraint} CHECK (status IN ({$allowed}))");

            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($values, $default): void {
            $blueprint->enum('status', $values)->default($default)->change();
        });
    }
};
