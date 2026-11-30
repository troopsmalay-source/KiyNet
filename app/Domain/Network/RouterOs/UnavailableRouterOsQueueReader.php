<?php

namespace App\Domain\Network\RouterOs;

use App\Domain\Network\Exceptions\NetworkCommandPending;

/**
 * Queue sampling stays disabled until RouterOS API access is verified on the
 * target RouterOS version. Sampling reports "disabled" instead of crashing the
 * scheduler with an unbindable dependency.
 */
class UnavailableRouterOsQueueReader implements RouterOsQueueReader
{
    public function queueCounters(string $queuePrefix): array
    {
        throw new NetworkCommandPending(
            'RouterOS API belum diaktifkan/diverifikasi di lab; sampling queue tetap pending.',
        );
    }

    public function isEnabled(): bool
    {
        return false;
    }
}
