<?php

namespace App\Support;

/**
 * RBAC: role -> permission mapping. Backend source of truth; sidebar
 * hides menu items only, real enforcement is `permission:` middleware
 * and Gate::allows backed by this class.
 */
class Rbac
{
    /** Role whose scope is the whole company (all partners, branches). */
    public const CENTRAL_ROLES = ['owner', 'super_admin', 'admin'];

    /** Read-only viewer roles: may not mutate financial/transaction data. */
    public const READ_ONLY_ROLES = ['owner'];

    /** @var array<string, list<string>> */
    private const ROLE_PERMISSIONS = [
        'owner' => ['*'],

        'super_admin' => ['*'],

        'finance' => [
            'payment.view', 'payment.create', 'payment.reconcile', 'payment.refund',
            'kas.view', 'kas.manage',
            'pengeluaran.view', 'pengeluaran.manage',
            'pendapatan.view', 'pendapatan.manage',
            'piutang.view', 'piutang.manage',
            'hutang.view', 'hutang.manage',
            'invoice.view',
            'laporan.view', 'laporan.financial',
            'pajak.view', 'pajak.manage',
            'audit.view',
        ],

        'admin_kantor' => [
            'customer.view', 'customer.create', 'customer.update',
            'cabang.view',
            'subscription.view', 'subscription.create', 'subscription.update',
            'invoice.view', 'invoice.create',
            'payment.view', 'payment.create',
            'pelanggan.view',
            'registrasi.view',
            'laporan.view',
        ],

        'admin' => [
            'customer.view', 'customer.create', 'customer.update', 'customer.transfer',
            'partner.view', 'partner.create', 'partner.update', 'partner.suspend',
            'package.view', 'package.manage',
            'paket.manage',
            'subscription.view', 'subscription.update', 'subscription.activate', 'subscription.suspend',
            'subscription.create', 'subscription.restore', 'subscription.change_package',
            'invoice.view', 'invoice.create', 'invoice.void',
            'invoice.public_link.create', 'invoice.public_link.revoke',
            'payment.view', 'payment.create', 'payment.reconcile', 'payment.refund',
            'partner.users.manage', 'partner.contract.view', 'partner.contract.manage', 'partner.contract.request',
            'tax.view', 'tax.create', 'tax.submit', 'tax.review', 'tax.report.partner',
            'report.billing',
            'integration.whatsapp.test',
            'audit.view',
            'settings.manage',
            'laporan.view',
            'komisi.view',
            'pelanggan.view',
            'registrasi.view',
            'cabang.view', 'cabang.manage',
            'paket.manage',
        ],

        'mitra' => [
            'customer.view', 'customer.create', 'customer.update',
            'partner.view',
            'package.view',
            'paket.manage',
            'subscription.view', 'subscription.update',
            'subscription.create', 'subscription.restore', 'subscription.change_package',
            'invoice.view', 'invoice.create',
            'invoice.public_link.create', 'invoice.public_link.revoke',
            'payment.view', 'payment.create',
            'partner.users.manage', 'partner.contract.view', 'partner.contract.request',
            'tax.view', 'tax.create', 'tax.submit',
            'report.billing',
            'komisi.view',
            'piutang.view',
        ],

        'teknisi' => [
            'customer.view',
            'instalasi.view', 'instalasi.manage',
            'tiket.view', 'tiket.manage',
            'perangkat.view',
            'network.status.view',
        ],

        'customer' => [
            'invoice.view.own',
            'payment.view.own', 'payment.create.own',
            'profile.view',
            'tiket.view.own', 'tiket.create.own',
            'payment.proof.submit',
        ],
    ];

    /** @return list<string> */
    public static function forRole(?string $roleName): array
    {
        if ($roleName === null) {
            return [];
        }

        return self::ROLE_PERMISSIONS[$roleName] ?? [];
    }

    public static function allows(?string $roleName, string $permission): bool
    {
        $permissions = self::forRole($roleName);

        return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
    }

    public static function isCentral(?string $roleName): bool
    {
        return in_array((string) $roleName, self::CENTRAL_ROLES, true);
    }

    public static function isReadOnly(?string $roleName): bool
    {
        return in_array((string) $roleName, self::READ_ONLY_ROLES, true);
    }
}
