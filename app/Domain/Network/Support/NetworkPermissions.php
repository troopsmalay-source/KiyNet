<?php

namespace App\Domain\Network\Support;

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Granular network permission catalog (Agent A contract names).
 *
 * The catalog is configuration driven so a deployment can map its own roles
 * without code changes. Roles are only the source of permissions; every check
 * in the application asks for a permission, never for a role name.
 */
final class NetworkPermissions
{
    public const DEVICE_VIEW = 'network.device.view';

    public const DEVICE_MANAGE = 'network.device.manage';

    public const SESSION_VIEW = 'network.session.view';

    public const SESSION_DISCONNECT = 'network.session.disconnect';

    public const USAGE_VIEW = 'network.usage.view';

    public const OUTBOX_MANAGE = 'network.outbox.manage';

    public const CREDENTIAL_MANAGE = 'network.credential.manage';

    /**
     * @param  array<string, array<int, string>>  $roleMap
     * @param  array<int, string>  $catalog
     */
    public function __construct(
        private readonly array $roleMap,
        private readonly array $catalog = [],
    ) {
    }

    public static function fromConfig(): self
    {
        return new self(
            (array) config('network.permissions.roles', []),
            (array) config('network.permissions.catalog', []),
        );
    }

    /**
     * @return array<int, string>
     */
    public function catalog(): array
    {
        return $this->catalog;
    }

    /**
     * @return array<int, string>
     */
    public function forRole(string $role): array
    {
        $granted = $this->roleMap[$role] ?? [];

        if (in_array('*', $granted, true)) {
            return $this->catalog !== [] ? $this->catalog : ['*'];
        }

        return array_values(array_unique($granted));
    }

    public function allows(User $user, string $permission): bool
    {
        $role = $user->role?->name;

        if ($role === null || $role === '') {
            return false;
        }

        $granted = $this->roleMap[$role] ?? [];

        return in_array('*', $granted, true) || in_array($permission, $granted, true);
    }

    public function assert(User $user, string $permission): void
    {
        if (! $this->allows($user, $permission)) {
            throw new AccessDeniedHttpException('Butuh izin '.$permission.'.');
        }
    }

    /**
     * Permissions that only central operators can hold (never granted to a
     * partner role), used to decide whether a user is a central operator.
     *
     * @return array<int, string>
     */
    public function centralPermissions(): array
    {
        return [self::DEVICE_VIEW, self::DEVICE_MANAGE];
    }
}
