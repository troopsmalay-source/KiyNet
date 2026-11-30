<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * RBAC: setiap role hanya melihat menu yang diizinkan; enforcement di
 * middleware `permission:` (backend), sidebar hanya menyembunyikan menu.
 */
class RbacAccessTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->withRole($role)->create();
    }

    public function test_owner_has_all_permissions_and_is_read_only(): void
    {
        $owner = $this->userWithRole('owner');

        $this->assertTrue(Rbac::allows('owner', 'payment.create'));
        $this->assertTrue(Rbac::allows('owner', 'hutang.view'));
        $this->assertTrue($owner->isReadOnly());
        $this->assertTrue($owner->isCentral());
    }

    public function test_finance_scope_is_financial_only(): void
    {
        $finance = $this->userWithRole('finance');

        $this->assertTrue($finance->can('payment.view'));
        $this->assertTrue($finance->can('hutang.view'));
        $this->assertFalse($finance->can('partner.view'));
        $this->assertFalse($finance->can('settings.manage'));
    }

    public function test_admin_kantor_scope(): void
    {
        $kantor = $this->userWithRole('admin_kantor');

        $this->assertTrue($kantor->can('customer.view'));
        $this->assertTrue($kantor->can('invoice.view'));
        $this->assertFalse($kantor->can('pajak.manage'));
        $this->assertFalse($kantor->can('settings.manage'));
    }

    public function test_teknisi_scope(): void
    {
        $teknisi = $this->userWithRole('teknisi');

        $this->assertTrue($teknisi->can('customer.view'));
        $this->assertFalse($teknisi->can('payment.view'));
        $this->assertFalse($teknisi->can('invoice.view'));
    }

    public function test_customer_scope_own_only(): void
    {
        $customer = $this->userWithRole('customer');

        $this->assertTrue($customer->can('invoice.view.own'));
        $this->assertFalse($customer->can('payment.view'));
    }

    public function test_mitra_scope_limited(): void
    {
        $mitra = $this->userWithRole('mitra');
        $this->assertTrue($mitra->can('customer.view'));
        // Mitra melihat mitra sendiri (partner.view di-scope mitra_id di controller).
        $this->assertTrue($mitra->can('partner.view'));
        $this->assertFalse($mitra->can('audit.view'));
    }

    public function test_dashboard_forbidden_for_customer_role(): void
    {
        // Customer punya menu sendiri (portal), bukan dashboard admin penuh.
        $customer = $this->userWithRole('customer');

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_finance_cannot_open_mitra(): void
    {
        $finance = $this->userWithRole('finance');

        $this->actingAs($finance)
            ->get(route('admin.mitra.index'))
            ->assertForbidden();
    }
}
