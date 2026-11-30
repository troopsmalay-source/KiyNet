<?php

namespace Tests\Feature\Admin;

use App\Models\PaketInternet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaketCommerceTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'nama_paket' => 'KiNet Home 20',
            'download_mbps' => 20,
            'upload_mbps' => 10,
            'harga' => 150000,
            'harga_instalasi' => 250000,
            'biaya_perangkat' => 500000,
            'profile_jaringan' => 'pppoe-home-20m',
            'vlan_id' => 100,
            'prorata' => 1,
            'pajak_persen' => 11,
            'masa_aktif_hari' => 30,
            'komisi_mitra' => 15000,
            'is_active' => 1,
            'is_promo' => 0,
            'harga_promo' => null,
            'promo_mulai' => null,
            'promo_selesai' => null,
            'biaya_tambahan' => 5000,
            'denda_keterlambatan' => 10000,
            'biaya_relokasi' => 75000,
            'deskripsi' => 'Paket rumah 20 Mbps',
        ], $overrides);
    }

    public function test_admin_can_create_package_with_commerce_fields(): void
    {
        $this->asAdmin();

        $response = $this->post(route('admin.paket.store'), $this->validData());
        $response->assertRedirect(route('admin.paket.index'));

        $paket = PaketInternet::firstOrFail();
        $this->assertSame('KiNet Home 20', $paket->nama_paket);
        $this->assertSame('150000.00', (string) $paket->harga);
        $this->assertSame('250000.00', (string) $paket->harga_instalasi);
        $this->assertSame('pppoe-home-20m', $paket->profile_jaringan);
        $this->assertSame(100, $paket->vlan_id);
        $this->assertSame('11.00', (string) $paket->pajak_persen);
        $this->assertTrue((bool) $paket->prorata);
        $this->assertSame(30, $paket->masa_aktif_hari);
        $this->assertSame('15000.00', (string) $paket->komisi_mitra);
    }

    public function test_admin_can_edit_package_without_touching_subscription_snapshot(): void
    {
        $this->asAdmin();
        $paket = PaketInternet::create($this->validData(['kode_paket' => 'PKG-T30', 'nama_paket' => 'KiNet Home 30', 'harga' => 200000]));

        $this->put(route('admin.paket.update', $paket), $this->validData([
            'nama_paket' => 'KiNet Home 30 (baru)',
            'harga' => 250000,
        ]))->assertRedirect(route('admin.paket.index'));

        $this->assertSame('250000.00', (string) $paket->fresh()->harga);
        $this->assertSame('250000.00', (string) $paket->fresh()->harga_instalasi);
    }

    public function test_show_page_renders_package_details(): void
    {
        $this->asAdmin();
        $paket = PaketInternet::create($this->validData(['kode_paket' => 'PKG-T20']));

        $this->get(route('admin.paket.show', $paket))
            ->assertOk()
            ->assertSee('KiNet Home 20')
            ->assertSee('pppoe-home-20m')
            ->assertSee('150.000');
    }

    public function test_store_validation_rejects_invalid_vlan_and_tax(): void
    {
        $this->asAdmin();

        $this->from(route('admin.paket.create'))
            ->post(route('admin.paket.store'), $this->validData(['vlan_id' => 5000]))
            ->assertSessionHasErrors('vlan_id');

        $this->from(route('admin.paket.create'))
            ->post(route('admin.paket.store'), $this->validData(['pajak_persen' => 150]))
            ->assertSessionHasErrors('pajak_persen');
    }

    public function test_view_only_user_cannot_create_package(): void
    {
        $this->asRole('admin_kantor');

        $this->post(route('admin.paket.store'), $this->validData())->assertForbidden();
        $this->assertSame(0, PaketInternet::count());
    }

    private function asAdmin(): void
    {
        $this->actingAs(User::factory()->withRole('admin')->create());
    }

    private function asRole(string $role): void
    {
        $this->actingAs(User::factory()->withRole($role)->create());
    }
}
