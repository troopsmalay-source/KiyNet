<?php

namespace App\Domain\Network\Support;

use App\Models\User;

/**
 * The sidebar entry point for the network module.
 *
 * The sidebar used to be limited to `super_admin` and `admin`, while the
 * router/NAS route also admits `network_operator`. That left the operator role
 * able to open the page but with no menu item leading to it. The entry is now
 * derived from the same permission catalog the routes use, and it always points
 * at a page the user is actually allowed to open (most specific first).
 *
 * Partner roles own only their own mitra, so the central widget (`network/widget`
 * is guarded to super_admin, admin, mitra and needs a central scope) is not a
 * valid landing page for them; they land on the partner usage page instead.
 */
final class NetworkMenu
{
    /**
     * The landing page shown as the parent link in network breadcrumbs: the
     * summary when the user may open it, otherwise its own entry page, so the
     * breadcrumb never points at a page that answers 403.
     */
    public static function homeFor(?User $user, string $current = 'admin.network.widget'): ?string
    {
        if ($user === null) {
            return null;
        }

        $permissions = NetworkPermissions::fromConfig();

        if ($permissions->allows($user, NetworkPermissions::USAGE_VIEW)
            && $user->mitra_id === null
            && $user->hasRole(['super_admin', 'admin'])) {
            return 'admin.network.widget';
        }

        return self::entryFor($user) === $current ? null : self::entryFor($user);
    }

    /**
     * Route name to link, or null when the user has no network access at all.
     */
    public static function entryFor(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        $permissions = NetworkPermissions::fromConfig();

        if ($user->mitra_id !== null) {
            return $permissions->allows($user, NetworkPermissions::USAGE_VIEW)
                ? 'admin.network.partner'
                : null;
        }

        // Ordered by what the role can actually open. `network.session.view`
        // alone does not admit the operator panel: `network/operator` is guarded
        // to super_admin/admin, so `network_operator` is landed on Router & NAS,
        // the page its permissions and the route guards agree on.
        $candidates = [
            'admin.network.operator' => [
                'permission' => NetworkPermissions::SESSION_VIEW,
                'roles' => ['super_admin', 'admin'],
            ],
            'admin.network.routers.index' => [
                'permission' => NetworkPermissions::DEVICE_VIEW,
                'roles' => ['super_admin', 'admin', 'network_operator'],
            ],
            'admin.network.widget' => [
                'permission' => NetworkPermissions::USAGE_VIEW,
                'roles' => ['super_admin', 'admin', 'mitra', 'mitra_admin', 'mitra_billing', 'mitra_operator'],
            ],
        ];

        foreach ($candidates as $route => $rule) {
            if ($permissions->allows($user, $rule['permission']) && $user->hasRole($rule['roles'])) {
                return $route;
            }
        }

        return null;
    }
}
