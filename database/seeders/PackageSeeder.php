<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Support\PackageServiceRepository;
use Illuminate\Database\Seeder;

/**
 * Isi tabel `packages` (katalog Paket & Layanan) dari resources/data/packages-mock.json.
 * Idempotent: baris dengan id yang sama tidak ditimpa (firstOrCreate), sehingga
 * status toggle yang sudah diubah operator tidak ter-reset saat seed ulang.
 */
class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $rows = (new PackageServiceRepository)->seedData();

        foreach ($rows as $row) {
            $id = (string) ($row['id'] ?? '');
            if ($id === '') {
                continue;
            }

            Package::query()->firstOrCreate(
                ['id' => $id],
                [
                    'nama' => (string) ($row['nama'] ?? $id),
                    'kategori' => (string) ($row['kategori'] ?? 'retail'),
                    'siklus_tagihan' => (string) ($row['siklus_tagihan'] ?? 'bulanan'),
                    'is_active' => (bool) ($row['is_active'] ?? true),
                    'is_custom' => (bool) ($row['is_custom'] ?? false),
                    'custom_pelanggan' => array_values((array) ($row['custom_pelanggan'] ?? [])),
                    'download_mbps' => (float) ($row['download_mbps'] ?? 0),
                    'upload_mbps' => (float) ($row['upload_mbps'] ?? 0),
                    'mikrotik_profile' => (string) ($row['mikrotik_profile'] ?? ''),
                    'rate_limit' => (string) ($row['rate_limit'] ?? ''),
                    'ip_pool' => (string) ($row['ip_pool'] ?? ''),
                    'queue_priority' => (int) ($row['queue_priority'] ?? 5),
                    'harga' => (float) ($row['harga'] ?? 0),
                    'biaya_instalasi' => (float) ($row['biaya_instalasi'] ?? 0),
                    'biaya_addon' => (float) ($row['biaya_addon'] ?? 0),
                    'diskon_jenis' => $row['diskon_jenis'] ?? null,
                    'diskon_value' => (float) ($row['diskon_value'] ?? 0),
                    'diskon_berlaku_sampai' => $row['diskon_berlaku_sampai'] ?? null,
                    'fup_enabled' => (bool) ($row['fup_enabled'] ?? false),
                    'fup_limit_gb' => $row['fup_limit_gb'] ?? null,
                    'fup_throttle_rx' => $row['fup_throttle_rx'] ?? null,
                    'fup_throttle_tx' => $row['fup_throttle_tx'] ?? null,
                    'fup_aksi' => $row['fup_aksi'] ?? null,
                ],
            );
        }
    }
}
