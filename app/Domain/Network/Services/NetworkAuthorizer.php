<?php

namespace App\Domain\Network\Services;

use App\Domain\Network\Dto\TrustedScope;
use App\Domain\Network\Support\NetworkPermissions;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Authorization bridge for the network module.
 *
 * Decisions are made on granular permissions from the Agent A catalog
 * (`network.device.view`, `network.usage.view`, ...); roles only supply the
 * permissions through `network.permissions.roles`. Tenant scope is always
 * derived from the authenticated user, never from HTTP input.
 */
final class NetworkAuthorizer
{
    private readonly NetworkPermissions $permissions;

    public function __construct(?NetworkPermissions $permissions = null)
    {
        $this->permissions = $permissions ?? NetworkPermissions::fromConfig();
    }

    public function permissions(): NetworkPermissions
    {
        return $this->permissions;
    }

    public function scopeFor(User $user): TrustedScope
    {
        if (! $user->is_active) {
            throw new AccessDeniedHttpException('Akun tidak aktif.');
        }

        foreach ($this->permissions->centralPermissions() as $permission) {
            if ($this->permissions->allows($user, $permission)) {
                return TrustedScope::central();
            }
        }

        if ($this->permissions->allows($user, NetworkPermissions::USAGE_VIEW) && $user->mitra_id !== null) {
            return TrustedScope::partner((int) $user->mitra_id);
        }

        throw new AccessDeniedHttpException('Tidak punya akses data jaringan.');
    }

    /**
     * Central-only actions require an explicit central permission.
     */
    public function assertCentral(User $user, string $permission = NetworkPermissions::DEVICE_MANAGE): TrustedScope
    {
        $this->permissions->assert($user, $permission);

        $scope = $this->scopeFor($user);
        $scope->assertCentral();

        return $scope;
    }

    public function assertCan(User $user, string $permission): TrustedScope
    {
        $this->permissions->assert($user, $permission);

        return $this->scopeFor($user);
    }
}
