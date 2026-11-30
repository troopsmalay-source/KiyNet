<?php

namespace App\Domain\Network\Services;

use App\Domain\Network\Dto\NetworkAccessCommand;
use App\Domain\Network\Models\NetworkAccessAssignment;
use App\Domain\Network\Models\RadiusSyncOutbox;
use App\Models\Langganan;
use App\Models\NetworkAccessProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

/**
 * Bridges the Langganan lifecycle (activate / suspend / restore / change-package)
 * to radius_sync_outbox, inside the caller's DB transaction.
 *
 * Rules:
 *  - the assignment row (network_access_assignments) is the network projection;
 *    business code writes desired state only through this service;
 *  - policy_version is bumped on every transition so superseded commands skip;
 *  - no password/secret enters the outbox payload.
 */
final class SubscriptionNetworkSync
{
    public function __construct(
        private readonly NetworkOutboxDispatcher $dispatcher,
        private readonly AssignmentNasBinder $binder,
    ) {
    }

    public function activate(Langganan $langganan, string $correlationId = null, ?int $nasDeviceId = null): ?RadiusSyncOutbox
    {
        return $this->transition($langganan, 'provision', 'active', $correlationId, null, $nasDeviceId);
    }

    public function suspend(Langganan $langganan, ?string $reason = null, string $correlationId = null, ?int $nasDeviceId = null): ?RadiusSyncOutbox
    {
        return $this->transition($langganan, 'suspend', 'suspended', $correlationId, $reason, $nasDeviceId);
    }

    public function restore(Langganan $langganan, string $correlationId = null, ?int $nasDeviceId = null): ?RadiusSyncOutbox
    {
        return $this->transition($langganan, 'restore', 'active', $correlationId, null, $nasDeviceId);
    }

    public function changePackage(Langganan $langganan, string $correlationId = null, ?int $nasDeviceId = null): ?RadiusSyncOutbox
    {
        return $this->transition($langganan, 'change_profile', 'active', $correlationId, null, $nasDeviceId);
    }

    private function transition(
        Langganan $langganan,
        string $commandType,
        string $desiredState,
        ?string $correlationId = null,
        ?string $reason = null,
        ?int $nasDeviceId = null,
    ): ?RadiusSyncOutbox {
        if (! in_array($commandType, ['provision', 'suspend', 'restore', 'change_profile'], true)) {
            throw new InvalidArgumentException("Unknown subscription transition: {$commandType}");
        }

        if ($langganan->pppoe_username === null || $langganan->pppoe_username === '') {
            // No PPPoE identity: nothing to project, keep the network untouched.
            return null;
        }

        return DB::transaction(function () use ($langganan, $commandType, $desiredState, $correlationId, $reason, $nasDeviceId) {
            // Creates the assignment when the subscription was saved before it
            // existed, and re-points it when the operator names another NAS.
            $assignment = $this->binder->bind($langganan, $nasDeviceId);

            if ($assignment === null) {
                return null;
            }

            if ($desiredState === 'terminated') {
                throw new LogicException('Termination is handled by the operator flow, not the lifecycle bridge.');
            }

            $assignment->desired_state = $desiredState;
            $assignment->policy_version = (int) $assignment->policy_version + 1;
            $assignment->save();

            $correlationId ??= (string) Str::uuid();

            if ($assignment->nas_device_id === null) {
                // Provisioning a subscriber with no target device is a blind
                // command: the router would never be told about them. Refuse
                // loudly instead of queuing something that cannot work.
                throw new LogicException(
                    'Langganan '.$langganan->id.' belum punya NAS; pilih router tujuan sebelum mengaktifkan.',
                );
            }

            $command = new NetworkAccessCommand(
                subscriptionId: (int) $langganan->id,
                customerId: (int) $langganan->pelanggan_id,
                partnerId: $assignment->partner_id !== null ? (int) $assignment->partner_id : null,
                username: (string) $langganan->pppoe_username,
                nasDeviceId: (int) $assignment->nas_device_id,
                profileCode: $assignment->profile?->code,
                policyVersion: (int) $assignment->policy_version,
                desiredState: $desiredState,
                correlationId: $correlationId,
                idempotencyKey: 'sub:'.$langganan->id.':'.$assignment->policy_version.':'.$commandType,
                reason: $reason,
                ipPool: $assignment->ip_pool,
            );

            return $this->dispatcher->enqueueAccessCommand($command, $commandType);
        });
    }
}
