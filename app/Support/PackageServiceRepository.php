<?php

namespace App\Support;

use App\Models\Package;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

/**
 * Sumber data "Paket & Layanan" (halaman admin/packages) — tabel `packages`.
 *
 * Sebelumnya membaca resources/data/packages-mock.json dan menyimpan
 * perubahan di sesi. Sekarang seluruh operasi (list, tambah, edit, toggle,
 * hapus) menulis ke tabel `packages` sehingga status pkg-switch persisten.
 * Baris awal diisi dari mock JSON via PackageSeeder.
 *
 * API publik tetap mengembalikan array agar view/controller tidak berubah.
 */
class PackageServiceRepository
{
    public const KATEGORI = ['retail' => 'Retail Rumah', 'bisnis' => 'Bisnis / SOHO', 'mitra' => 'Mitra Reseller', 'dedicated' => 'Khusus / Dedicated'];

    public const SIKLUS = ['bulanan' => 'Bulanan / 30 Hari', 'prabayar' => 'Pra-bayar', 'pascabayar' => 'Pasca-bayar'];

    public const FUP_AKSI = ['throttle' => 'Turunkan Kecepatan', 'isolir' => 'Isolir Sementara', 'kuota' => 'Beli Kuota Tambahan'];

    public const PROFILES = ['home-10m', 'home-20m', 'home-30m', 'biz-50m', 'biz-100m', 'ded-100m-sym', 'mitra-30m', 'ded-50m-sym', 'biz-200m'];

    public function all(): Collection
    {
        return Package::query()->orderBy('id')->get()->map(fn (Package $p) => $p->toArray())->values();
    }

    public function active(): Collection
    {
        return $this->all()->filter(fn (array $row) => $row['is_active']);
    }

    public function customPackages(): Collection
    {
        return $this->all()->filter(fn (array $row) => $row['is_custom']);
    }

    public function inactive(): Collection
    {
        return $this->all()->filter(fn (array $row) => ! $row['is_active']);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function filter(array $filters): Collection
    {
        $search = trim((string) ($filters['q'] ?? ''));

        return $this->all()
            ->when($search !== '', fn (Collection $rows) => $rows->filter(function (array $row) use ($search): bool {
                $needle = mb_strtolower($search);

                foreach (['nama', 'mikrotik_profile', 'id'] as $field) {
                    if (str_contains(mb_strtolower((string) ($row[$field] ?? '')), $needle)) {
                        return true;
                    }
                }

                return false;
            }))
            ->when(filled($filters['status'] ?? null), function (Collection $rows) use ($filters): Collection {
                return $rows->filter(fn (array $row) => $filters['status'] === 'active' ? $row['is_active'] : ! $row['is_active']);
            })
            ->when(filled($filters['kategori'] ?? null), fn (Collection $rows) => $rows->where('kategori', $filters['kategori']))
            ->when(filled($filters['profile'] ?? null), fn (Collection $rows) => $rows->where('mikrotik_profile', $filters['profile']))
            ->when(filled($filters['kecepatan'] ?? null), function (Collection $rows) use ($filters): Collection {
                return $rows->filter(function (array $row) use ($filters): bool {
                    return match ($filters['kecepatan']) {
                        '<10' => $row['download_mbps'] < 10,
                        '10-30' => $row['download_mbps'] >= 10 && $row['download_mbps'] <= 30,
                        '31-100' => $row['download_mbps'] > 30 && $row['download_mbps'] <= 100,
                        '>100' => $row['download_mbps'] > 100,
                        default => true,
                    };
                });
            })
            ->values();
    }

    public function find(string $id): ?array
    {
        $p = Package::query()->find($id);

        return $p?->toArray();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        $sequence = (int) Package::query()
            ->pluck('id')
            ->map(fn (string $id) => (int) ltrim($id, 'PKG-') ?: 0)
            ->max() + 1;

        $id = 'PKG-'.str_pad((string) max(1, $sequence), 3, '0', STR_PAD_LEFT);

        $record = Package::query()->create(['id' => $id] + $this->normalize($data));

        return $record->toArray();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(string $id, array $data): void
    {
        $package = Package::query()->find($id);

        if ($package === null) {
            return;
        }

        $package->update($this->normalize(array_replace($package->toArray(), $data)));
    }

    public function toggleStatus(string $id): void
    {
        $package = Package::query()->find($id);

        if ($package === null) {
            return;
        }

        $package->update(['is_active' => ! $package->is_active]);
    }

    public function destroy(string $id): void
    {
        Package::query()->whereKey($id)->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        return [
            'nama' => (string) $data['nama'],
            'kategori' => (string) $data['kategori'],
            'siklus_tagihan' => (string) ($data['siklus_tagihan'] ?? 'bulanan'),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'is_custom' => (bool) ($data['is_custom'] ?? false),
            'custom_pelanggan' => array_values((array) ($data['custom_pelanggan'] ?? [])),
            'download_mbps' => (float) ($data['download_mbps'] ?? 0),
            'upload_mbps' => (float) ($data['upload_mbps'] ?? 0),
            'mikrotik_profile' => (string) ($data['mikrotik_profile'] ?? ''),
            'rate_limit' => (string) ($data['rate_limit'] ?? ''),
            'ip_pool' => (string) ($data['ip_pool'] ?? ''),
            'queue_priority' => (int) ($data['queue_priority'] ?? 5),
            'harga' => (float) ($data['harga'] ?? 0),
            'biaya_instalasi' => (float) ($data['biaya_instalasi'] ?? 0),
            'biaya_addon' => (float) ($data['biaya_addon'] ?? 0),
            'diskon_jenis' => $data['diskon_jenis'] ?? null,
            'diskon_value' => (float) ($data['diskon_value'] ?? 0),
            'diskon_berlaku_sampai' => filled($data['diskon_berlaku_sampai'] ?? null) ? $data['diskon_berlaku_sampai'] : null,
            'fup_enabled' => (bool) ($data['fup_enabled'] ?? false),
            'fup_limit_gb' => isset($data['fup_limit_gb']) && $data['fup_limit_gb'] !== '' ? (float) $data['fup_limit_gb'] : null,
            'fup_throttle_rx' => isset($data['fup_throttle_rx']) && $data['fup_throttle_rx'] !== '' ? (float) $data['fup_throttle_rx'] : null,
            'fup_throttle_tx' => isset($data['fup_throttle_tx']) && $data['fup_throttle_tx'] !== '' ? (float) $data['fup_throttle_tx'] : null,
            'fup_aksi' => $data['fup_aksi'] ?? null,
        ];
    }

    /**
     * Data awal dari mock JSON (dipakai PackageSeeder).
     *
     * @return array<int, array<string, mixed>>
     */
    public function seedData(): array
    {
        $path = resource_path('data/packages-mock.json');

        if (! File::exists($path)) {
            return [];
        }

        return File::json($path)['packages'] ?? [];
    }
}
