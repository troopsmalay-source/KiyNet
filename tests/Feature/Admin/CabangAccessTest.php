<?php

namespace Tests\Feature\Admin;

use App\Models\Cabang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CabangAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeCabang(string $kode = 'BR001'): Cabang
    {
        return Cabang::create([
            'kode_cabang' => $kode,
            'nama_cabang' => 'Cabang Medan',
            'alamat' => 'Jl. Sisingamangaraja',
            'area_coverage' => "Medan Kota\nMedan Baru",
            'status' => 'aktif',
        ]);
    }

    public function test_admin_can_create_and_update_cabang(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $adminCabang = User::factory()->withRole('admin_kantor')->create();

        $this->actingAs($admin)->post(route('admin.cabang-area.store'), [
            'kode_cabang' => 'BR009',
            'nama_cabang' => 'Cabang Binjai',
            'alamat' => 'Jl. Sudirman',
            'area_coverage' => 'Binjai Kota',
            'status' => 'aktif',
            'admin_user_id' => $adminCabang->id,
        ])->assertRedirect(route('admin.cabang-area.index'));

        $cabang = Cabang::where('kode_cabang', 'BR009')->firstOrFail();
        $this->assertSame('Binjai Kota', $cabang->area_coverage);
        $this->assertSame($adminCabang->id, $cabang->admin_user_id);

        $this->actingAs($admin)->get(route('admin.cabang-area.show', $cabang))
            ->assertOk()
            ->assertSee('Binjai Kota')
            ->assertSee('Cabang Binjai');

        $this->actingAs($admin)->put(route('admin.cabang-area.status', $cabang), ['status' => 'nonaktif'])
            ->assertRedirect();

        $this->assertSame('nonaktif', $cabang->refresh()->status);
    }

    public function test_admin_kantor_can_view_but_not_manage(): void
    {
        $cabang = $this->makeCabang();
        $adminKantor = User::factory()->withRole('admin_kantor')->create();

        $this->actingAs($adminKantor)->get(route('admin.cabang-area.index'))->assertOk();
        $this->actingAs($adminKantor)->get(route('admin.cabang-area.show', $cabang))->assertOk();
        $this->actingAs($adminKantor)->get(route('admin.cabang-area.create'))->assertForbidden();
    }

    public function test_role_without_cabang_permission_is_forbidden(): void
    {
        $cabang = $this->makeCabang();
        $teknisi = User::factory()->withRole('teknisi')->create();

        $this->actingAs($teknisi)->get(route('admin.cabang-area.index'))->assertForbidden();
        $this->actingAs($teknisi)->get(route('admin.cabang-area.show', $cabang))->assertForbidden();
    }
}
