<?php

namespace Database\Seeders;

use App\Models\Mitra;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun demo untuk semua level hak akses. Password sengaja dibuat seragam
 * (DEMO_PASSWORD) supaya tombol "Auto isi" di halaman login selalu berhasil.
 * Hanya untuk lingkungan demo/local; aman dijalankan berulang (idempotent).
 */
class DemoAccountsSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Demo123!';

    /** Mitra A/B/C mengacu ke tiga mitra aktif hasil seeder KiNetSeeder. */
    private const MITRA_LEVELS = [
        'A' => 'MT-DEMO-001',
        'B' => 'MT-DEMO-002',
        'C' => 'MT-DEMO-003',
    ];

    public function run(): void
    {
        $roles = Role::query()->pluck('id', 'name');
        $mitras = Mitra::query()->whereIn('kode_mitra', self::MITRA_LEVELS)->get()->keyBy('kode_mitra');

        $superAdmin = $roles['super_admin'] ?? null;
        $admin = $roles['admin'] ?? null;
        $mitraRole = $roles['mitra'] ?? null;

        // 1) Superadmin — akses penuh.
        $this->upsert('Super Admin KiyNet', 'superadmin@kiynet.id', $superAdmin, null);

        // 2) Admin KiyNet — mengikuti tugas admin (kelola mitra, pelanggan, tagihan).
        $this->upsert('Admin KiyNet', 'admin@kiynet.id', $admin, null);

        foreach (self::MITRA_LEVELS as $level => $kodeMitra) {
            $mitra = $mitras->get($kodeMitra);
            if ($mitra === null) {
                continue;
            }

            $slug = strtolower($level);

            // 3) Mitra A/B/C — akun pemilik mitra (bukan admin mitra).
            $this->upsert("Mitra {$level}", "mitra.{$slug}@kiynet.id", $mitraRole, $mitra->id, false);

            // 4) Admin Mitra A/B/C — akun operator di bawah mitra tersebut.
            $this->upsert("Admin Mitra {$level}", "admin.mitra.{$slug}@kiynet.id", $mitraRole, $mitra->id, true);
        }
    }

    private function upsert(string $name, string $email, ?int $roleId, ?int $mitraId, bool $isAdminMitra = false): void
    {
        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make(self::DEMO_PASSWORD),
                'role_id' => $roleId,
                'mitra_id' => $mitraId,
                'is_admin_mitra' => $isAdminMitra,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
