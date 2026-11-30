<?php

namespace App\Domain\Network\Services;

use App\Domain\Network\Models\NetworkAccessAssignment;
use App\Domain\Network\Models\RadiusSyncOutbox;
use App\Models\Langganan;
use Illuminate\Support\Facades\DB;

/**
 * Creates and repairs the network projection of a subscription.
 *
 * Kept separate from SubscriptionNetworkSync (which only shifts desired state)
 * so the "which router is this customer on" decision lives in one place.
 */
final class AssignmentNasBinder
{
    public function __construct(private readonly NasDeviceResolver $resolver)
    {
    }

    /**
     * Makes sure the subscription has an assignment row carrying a NAS.
     *
     * Returns the assignment, or null when the subscription has no PPPoE
     * identity (nothing is projected to the network in that case).
     */
    public function bind(Langganan $langganan, ?int $nasDeviceId = null): ?NetworkAccessAssignment
    {
        $username = trim((string) $langganan->pppoe_username);

        if ($username === '') {
            return null;
        }

        $resolved = $this->resolver->resolveForSubscription($langganan, $nasDeviceId);
        $nas = $resolved['nas'];

        return DB::transaction(function () use ($langganan, $username, $nas) {
            $assignment = NetworkAccessAssignment::query()
                ->where('subscription_id', $langganan->id)
                ->lockForUpdate()
                ->first();

            if ($assignment === null) {
                return NetworkAccessAssignment::query()->create([
                    'subscription_id' => $langganan->id,
                    'customer_id' => $langganan->pelanggan_id,
                    'partner_id' => $langganan->pelanggan?->mitra_id,
                    'nas_device_id' => $nas?->getKey(),
                    'pppoe_username' => $username,
                    'desired_state' => $this->desiredStateFor((string) $langganan->status),
                    'policy_version' => 1,
                ]);
            }

            $changed = false;

            if ($nas !== null && (int) $assignment->nas_device_id !== (int) $nas->getKey()) {
                $assignment->nas_device_id = (int) $nas->getKey();
                $changed = true;
            }

            if ($assignment->partner_id === null && $langganan->pelanggan?->mitra_id !== null) {
                $assignment->partner_id = (int) $langganan->pelanggan->mitra_id;
                $changed = true;
            }

            if ($changed) {
                // A device change must reach the router, so supersede whatever
                // was queued for the old device.
                $assignment->policy_version = (int) $assignment->policy_version + 1;
                $assignment->save();

                $this->supersedePendingCommands($assignment);
            }

            return $assignment;
        });
    }

    public function desiredStateFor(string $langgananStatus): string
    {
        return match ($langgananStatus) {
            'aktif' => 'active',
            'ditangguhkan' => 'suspended',
            'berhenti' => 'terminated',
            default => 'active',
        };
    }

    private function supersedePendingCommands(NetworkAccessAssignment $assignment): void
    {
        RadiusSyncOutbox::query()
            ->where('aggregate_type', 'subscription')
            ->where('aggregate_id', $assignment->subscription_id)
            ->whereIn('status', [RadiusSyncOutbox::PENDING, RadiusSyncOutbox::FAILED])
            ->update([
                'status' => RadiusSyncOutbox::SUPERSEDED,
                'last_error' => 'NAS diganti; perintah ini tidak lagi menargetkan perangkat yang benar.',
                'available_at' => null,
                'locked_at' => null,
            ]);
    }
}
