<?php

namespace Tests\Feature\Admin;

use App\Models\Cabang;
use App\Models\Mitra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraDetailTest extends TestCase
{
    use RefreshDatabase;

    private function makeMitra(string $kode): Mitra
    {
        return Mitra::create([
            'kode_mitra' => $kode,
            'nama_mitra' => 'Mitra '.$kode,
            'status' => 'aktif',
            'komisi_persen' => 12.5,
            'sistem_komisi' => 'persen',
            'saldo_komisi' => 250000,
            'rekening_bank' => 'BCA',
            'rekening_nomor' => '1234567890',
            'rekening_nama' => 'Mitra '.$kode,
        ]);
    }

    public function test_detail_page_shows_new_partner_fields(): void
    {
        $cabang = Cabang::create(['kode_cabang' => 'BR001', 'nama_cabang' => 'Cabang Medan', 'status' => 'aktif']);
        $mitra = $this->makeMitra('MT-DETAIL-1');
        $mitra->update(['cabang_id' => $cabang->id, 'area' => 'Medan Kota']);

        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->get(route('admin.mitra.show', $mitra))
            ->assertOk()
            ->assertSee('Cabang Medan')
            ->assertSee('Medan Kota')
            ->assertSee('12.5')
            ->assertSee('1234567890');
    }

    public function test_store_and_update_persist_new_partner_fields(): void
    {
        $cabang = Cabang::create(['kode_cabang' => 'BR002', 'nama_cabang' => 'Cabang Binjai', 'status' => 'aktif']);
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)->post(route('admin.mitra.store'), [
            'nama_mitra' => 'Mitra Baru',
            'status' => 'pending',
            'cabang_id' => $cabang->id,
            'area' => 'Binjai Timur',
            'komisi_persen' => 8,
            'sistem_komisi' => 'flat',
            'saldo_komisi' => 100000,
            'rekening_bank' => 'BRI',
            'rekening_nomor' => '99887766',
            'rekening_nama' => 'Mitra Baru',
        ])->assertRedirect(route('admin.mitra.index'));

        $mitra = Mitra::where('nama_mitra', 'Mitra Baru')->firstOrFail();
        $this->assertSame($cabang->id, $mitra->cabang_id);
        $this->assertSame('Binjai Timur', $mitra->area);
        $this->assertSame('flat', $mitra->sistem_komisi);
        $this->assertSame('BRI', $mitra->rekening_bank);

        $this->actingAs($admin)->put(route('admin.mitra.update', $mitra), [
            'nama_mitra' => 'Mitra Baru',
            'status' => 'aktif',
            'area' => 'Binjai Kota',
            'komisi_persen' => 10,
            'sistem_komisi' => 'persen',
            'saldo_komisi' => 150000,
        ])->assertRedirect(route('admin.mitra.index'));

        $mitra->refresh();
        $this->assertSame('Binjai Kota', $mitra->area);
        $this->assertSame('aktif', $mitra->status);
        $this->assertSame('10.00', $mitra->komisi_persen);
    }

    public function test_create_and_edit_forms_render_partner_fields(): void
    {
        $cabang = Cabang::create(['kode_cabang' => 'BR003', 'nama_cabang' => 'Cabang Deli Serdang', 'status' => 'aktif']);
        $mitra = $this->makeMitra('MT-FORM');
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)->get(route('admin.mitra.create'))
            ->assertOk()
            ->assertSee('Cabang Deli Serdang')
            ->assertSee('name="komisi_persen"', false)
            ->assertSee('name="rekening_nomor"', false);

        $this->actingAs($admin)->get(route('admin.mitra.edit', $mitra))
            ->assertOk()
            ->assertSee('name="sistem_komisi"', false)
            ->assertSee('1234567890');
    }

    public function test_mitra_cannot_open_another_partner_detail(): void
    {
        $own = $this->makeMitra('MT-OWN');
        $other = $this->makeMitra('MT-OTHER');

        $user = User::factory()->withRole('mitra')->create(['mitra_id' => $own->id]);

        $this->actingAs($user)->get(route('admin.mitra.show', $own))->assertOk();
        $this->actingAs($user)->get(route('admin.mitra.show', $other))->assertForbidden();
    }
}
