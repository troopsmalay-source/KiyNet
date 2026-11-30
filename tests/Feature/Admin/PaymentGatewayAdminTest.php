<?php

namespace Tests\Feature\Admin;

use App\Models\PaymentGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Halaman admin payment_gateway: akses berbasis role, konfigurasi non-rahasia,
 * dan credential yang hanya bisa ditulis (tidak pernah dikirim balik).
 */
class PaymentGatewayAdminTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $roleId = DB::table('roles')->where('name', $role)->value('id') ?? DB::table('roles')->insertGetId([
            'name' => $role,
            'label' => ucfirst($role),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create();
        DB::table('users')->where('id', $user->id)->update(['role_id' => $roleId]);

        return $user->fresh();
    }

    private function gateway(array $overrides = []): PaymentGateway
    {
        return PaymentGateway::create(array_merge([
            'provider' => 'midtrans',
            'nama_kanal' => 'Midtrans QRIS',
            'konfigurasi' => ['methods' => ['qris'], 'checkout' => 'snap'],
            'is_active' => true,
        ], $overrides));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.gateways.index'))->assertRedirect(route('login'));
    }

    public function test_non_billing_roles_cannot_open_or_change_channels(): void
    {
        $gateway = $this->gateway();
        $mitra = $this->userWithRole('mitra');

        $this->actingAs($mitra)->get(route('admin.gateways.index'))->assertForbidden();
        $this->actingAs($mitra)->put(route('admin.gateways.update', $gateway), [
            'konfigurasi' => '{"methods":["qris"]}',
        ])->assertForbidden();
        $this->actingAs($mitra)->post(route('admin.gateways.toggle', $gateway))->assertForbidden();

        $this->assertTrue($gateway->fresh()->is_active);
    }

    public function test_index_lists_channels_without_exposing_credential(): void
    {
        $this->gateway(['credential_encrypted' => Crypt::encryptString('server-key-rahasia')]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('admin.gateways.index'))
            ->assertOk()
            ->assertSee('Midtrans QRIS')
            ->assertSee('Tersimpan')
            ->assertSee('name="credential"', false)
            ->assertSee('type="password"', false)
            ->assertDontSee('server-key-rahasia');
    }

    public function test_update_saves_configuration_and_encrypts_credential(): void
    {
        $gateway = $this->gateway();
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->put(route('admin.gateways.update', $gateway), [
                'konfigurasi' => '{"methods":["qris","virtual_account"],"checkout":"redirect"}',
                'credential' => 'server-key-baru',
            ])
            ->assertRedirect(route('admin.gateways.index'))
            ->assertSessionHas('success');

        $gateway->refresh();

        $this->assertSame(['qris', 'virtual_account'], $gateway->methods());
        $this->assertSame('redirect', $gateway->konfigurasi['checkout']);
        $this->assertNotSame('server-key-baru', $gateway->credential_encrypted);
        $this->assertSame('server-key-baru', Crypt::decryptString($gateway->credential_encrypted));
    }

    public function test_update_keeps_existing_credential_when_field_left_blank(): void
    {
        $gateway = $this->gateway(['credential_encrypted' => Crypt::encryptString('kunci-lama')]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('admin.gateways.update', $gateway), [
                'konfigurasi' => '{"methods":["qris"]}',
                'credential' => '',
            ])
            ->assertRedirect(route('admin.gateways.index'));

        $this->assertSame('kunci-lama', Crypt::decryptString($gateway->fresh()->credential_encrypted));
    }

    public function test_update_rejects_invalid_json_and_unknown_methods(): void
    {
        $gateway = $this->gateway();
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->put(route('admin.gateways.update', $gateway), ['konfigurasi' => 'bukan json'])
            ->assertSessionHasErrors('konfigurasi');

        $this->actingAs($admin)
            ->put(route('admin.gateways.update', $gateway), ['konfigurasi' => '{"methods":["bitcoin"]}'])
            ->assertSessionHasErrors('konfigurasi');

        $this->actingAs($admin)
            ->put(route('admin.gateways.update', $gateway), ['konfigurasi' => '{"methods":[]}'])
            ->assertSessionHasErrors('konfigurasi');

        $this->assertSame(['qris'], $gateway->fresh()->methods());
    }

    public function test_admin_can_update_configuration_and_toggle_without_touching_credential(): void
    {
        $gateway = $this->gateway(['credential_encrypted' => Crypt::encryptString('kunci-rahasia')]);
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->put(route('admin.gateways.update', $gateway), [
                'konfigurasi' => '{"methods":["qris"],"checkout":"redirect"}',
            ])
            ->assertRedirect(route('admin.gateways.index'))
            ->assertSessionHas('success');

        $this->assertSame('redirect', $gateway->fresh()->konfigurasi['checkout']);
        $this->assertSame('kunci-rahasia', Crypt::decryptString($gateway->fresh()->credential_encrypted));

        $this->actingAs($admin)
            ->post(route('admin.gateways.toggle', $gateway))
            ->assertRedirect(route('admin.gateways.index'));

        $this->assertFalse($gateway->fresh()->is_active);
    }

    public function test_admin_cannot_write_or_delete_credential(): void
    {
        $gateway = $this->gateway(['credential_encrypted' => Crypt::encryptString('kunci-rahasia')]);
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->put(route('admin.gateways.update', $gateway), [
                'konfigurasi' => '{"methods":["qris"]}',
                'credential' => 'kunci-penyusup',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.gateways.update', $gateway), [
                'konfigurasi' => '{"methods":["qris"]}',
                'hapus_credential' => '1',
            ])
            ->assertForbidden();

        $gateway->refresh();

        $this->assertSame('kunci-rahasia', Crypt::decryptString($gateway->credential_encrypted));
        $this->assertSame('snap', $gateway->konfigurasi['checkout']);
    }

    public function test_admin_does_not_get_credential_field_in_the_form(): void
    {
        $this->gateway(['credential_encrypted' => Crypt::encryptString('kunci-rahasia')]);

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.gateways.index'))
            ->assertOk()
            ->assertSee('Credential hanya bisa diubah super admin.')
            ->assertDontSee('name="credential"', false);

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('admin.gateways.index'))
            ->assertOk()
            ->assertSee('name="credential"', false);
    }

    public function test_toggle_flips_active_flag(): void
    {
        $gateway = $this->gateway();
        $admin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->post(route('admin.gateways.toggle', $gateway))
            ->assertRedirect(route('admin.gateways.index'));

        $this->assertFalse($gateway->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('admin.gateways.toggle', $gateway))
            ->assertRedirect(route('admin.gateways.index'));

        $this->assertTrue($gateway->fresh()->is_active);
    }
}
