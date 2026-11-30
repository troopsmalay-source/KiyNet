<?php

namespace App\Domain\Network\Services;

use App\Domain\Network\Models\NasDevice;
use App\Models\Langganan;
use App\Models\Pelanggan;

/**
 * Decides which NAS a subscription's PPPoE tunnel terminates on.
 *
 * Background: `langganan` had no pointer to a router and `pelanggan` has no POP
 * column, so every `network_access_assignments` row was created with a null
 * `nas_device_id` and the outbox commands (provision, suspend, restore,
 * disconnect) had no device to target.
 *
 * The NAS is therefore chosen explicitly when the subscription is created. When
 * the operator leaves it empty we only accept an unambiguous suggestion: a POP
 * column, if this schema ever grows one, that matches exactly one active NAS.
 * Guessing between routers is never allowed — the wrong router silently rejects
 * the customer's login.
 */
final class NasDeviceResolver
{
    /**
     * @return array{
     *     nas: NasDevice|null,
     *     source: string,
     *     candidates: array<int, string>,
     *     reason: string|null
     * }
     */
    public function resolve(?string $locality = null, ?int $explicitNasId = null): array
    {
        if ($explicitNasId !== null) {
            $nas = NasDevice::query()
                ->whereKey($explicitNasId)
                ->where('status', 'active')
                ->first();

            return $nas !== null
                ? ['nas' => $nas, 'source' => 'eksplisit', 'candidates' => [], 'reason' => null]
                : [
                    'nas' => null,
                    'source' => 'eksplisit',
                    'candidates' => [],
                    'reason' => 'NAS yang dipilih tidak ditemukan atau tidak berstatus active.',
                ];
        }

        $locality = trim((string) $locality);

        if ($locality === '') {
            return [
                'nas' => null,
                'source' => 'kosong',
                'candidates' => [],
                'reason' => 'NAS belum dipilih dan tidak ada data lokasi pelanggan untuk menebak dengan aman.',
            ];
        }

        $candidates = NasDevice::query()
            ->where('status', 'active')
            ->where(function ($query) use ($locality) {
                $needle = mb_strtolower($locality);
                $query->whereRaw('lower(code) = ?', [$needle])
                    ->orWhereRaw('lower(site_label) = ?', [$needle]);
            })
            ->orderBy('code')
            ->get();

        if ($candidates->count() === 1) {
            return ['nas' => $candidates->first(), 'source' => 'lokasi', 'candidates' => [], 'reason' => null];
        }

        return [
            'nas' => null,
            'source' => 'lokasi',
            'candidates' => $candidates->pluck('code')->all(),
            'reason' => $candidates->isEmpty()
                ? 'Tidak ada NAS aktif yang cocok dengan lokasi "'.$locality.'".'
                : 'Lokasi "'.$locality.'" cocok dengan '.$candidates->count().' NAS, jadi tidak dipilih otomatis.',
        ];
    }

    public function resolveForSubscription(Langganan $langganan, ?int $explicitNasId = null): array
    {
        return $this->resolve(null, $explicitNasId);
    }

    public function resolveForCustomer(Pelanggan $customer, ?int $explicitNasId = null): array
    {
        return $this->resolve(null, $explicitNasId);
    }

    /**
     * Safe form options. Only identity columns are read, so no secret can leak.
     *
     * @return array<int, array{id: int, label: string}>
     */
    public function options(): array
    {
        return NasDevice::query()
            ->where('status', 'active')
            ->orderBy('code')
            ->get(['id', 'code', 'site_label'])
            ->map(fn (NasDevice $nas) => [
                'id' => (int) $nas->getKey(),
                'label' => $nas->code.($nas->site_label ? ' — '.$nas->site_label : ''),
            ])
            ->all();
    }
}
