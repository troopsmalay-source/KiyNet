<?php

namespace Tests\Feature\Admin;

use App\Models\Cabang;
use App\Models\Langganan;
use App\Models\Mitra;
use App\Models\PaketInternet;
use App\Models\Pelanggan;
use App\Models\PengingatTagihan;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PelangganDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Cabang $cabang;

    private Mitra $mitra;

    private PaketInternet $paket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->withRole('admin')->create();
        $this->cabang = Cabang::create(['kode_cabang' => 'BR001', 'nama_cabang' => 'Cabang Medan', 'status' => 'aktif']);
        $this->mitra = Mitra::create(['kode_mitra' => 'MT-01', 'nama_mitra' => 'Mitra Satu', 'status' => 'aktif']);
        $this->paket = PaketInternet::create([
            'kode_paket' => 'PK-20', 'nama_paket' => 'Home 20', 'download_mbps' => 20, 'upload_mbps' => 5, 'harga' => 150000,
        ]);
    }

    private function makeCustomer(string $kode, array $override = []): Pelanggan
    {
        return Pelanggan::create(array_merge([
            'kode_pelanggan' => $kode,
            'nama_pelanggan' => 'Pelanggan '.$kode,
            'no_hp' => '081200000001',
            'whatsapp' => '081200000001',
            'alamat_pasang' => 'Jl. Uji',
            'status' => 'active',
            'mitra_id' => $this->mitra->id,
            'cabang_id' => $this->cabang->id,
            'mac_address' => 'AA:BB:CC:00:11:22',
        ], $override));
    }

    private function makeSubscription(Pelanggan $pelanggan, string $ip): Langganan
    {
        return Langganan::create([
            'pelanggan_id' => $pelanggan->id,
            'paket_internet_id' => $this->paket->id,
            'tanggal_aktivasi' => '2026-11-01',
            'hari_aktivasi' => 1,
            'harga_snapshot' => 150000,
            'status' => 'aktif',
            'ip_static' => $ip,
        ]);
    }

    public function test_index_filters_by_status_paket_and_cabang(): void
    {
        $active = $this->makeCustomer('C-001');
        $this->makeSubscription($active, '10.10.10.20');
        $this->makeCustomer('C-002', ['status' => 'isolated', 'cabang_id' => null]);

        $this->actingAs($this->admin)
            ->get(route('admin.pelanggan.index', ['status' => 'active', 'paket_id' => $this->paket->id]))
            ->assertOk()
            ->assertSee('C-001')
            ->assertDontSee('C-002');

        $this->actingAs($this->admin)
            ->get(route('admin.pelanggan.index', ['cabang_id' => $this->cabang->id, 'status' => 'isolated']))
            ->assertOk()
            ->assertDontSee('C-002');
    }

    public function test_search_matches_ip_and_mac(): void
    {
        $customer = $this->makeCustomer('C-IP');
        $this->makeSubscription($customer, '10.10.10.20');

        $this->actingAs($this->admin)->get(route('admin.pelanggan.index', ['q' => '10.10.10.20']))
            ->assertOk()
            ->assertSee('C-IP');

        $this->actingAs($this->admin)->get(route('admin.pelanggan.index', ['q' => 'AA:BB:CC']))
            ->assertOk()
            ->assertSee('C-IP');
    }

    public function test_export_streams_filtered_csv(): void
    {
        $this->makeCustomer('C-EXP');

        $response = $this->actingAs($this->admin)->get(route('admin.pelanggan.export', ['status' => 'active']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $body = $response->streamedContent();
        $this->assertStringContainsString('kode_pelanggan', $body);
        $this->assertStringContainsString('C-EXP', $body);
    }

    public function test_import_creates_and_updates_customers(): void
    {
        $this->makeCustomer('C-OLD', ['nama_pelanggan' => 'Nama Lama']);

        $csv = implode("\n", [
            'kode_pelanggan,nama_pelanggan,no_hp,status,cabang_kode,mitra_kode,mac_address',
            'C-OLD,Nama Baru,081200000009,active,BR001,MT-01,AA:BB:CC:DD:EE:01',
            'C-NEW,Pelanggan Baru,081200000010,lead,BR001,MT-01,AA:BB:CC:DD:EE:02',
        ]);

        $file = UploadedFile::fake()->createWithContent('pelanggan.csv', $csv);

        $this->actingAs($this->admin)->post(route('admin.pelanggan.import'), ['file' => $file])
            ->assertRedirect();

        $this->assertSame('Nama Baru', Pelanggan::where('kode_pelanggan', 'C-OLD')->value('nama_pelanggan'));
        $this->assertSame('lead', Pelanggan::where('kode_pelanggan', 'C-NEW')->value('status'));
        $this->assertSame($this->cabang->id, Pelanggan::where('kode_pelanggan', 'C-NEW')->value('cabang_id'));
    }

    public function test_bulk_isolate_and_reminder(): void
    {
        $first = $this->makeCustomer('C-B1');
        $second = $this->makeCustomer('C-B2');
        $langganan = $this->makeSubscription($first, '10.10.10.30');

        Tagihan::create([
            'pelanggan_id' => $first->id,
            'langganan_id' => $langganan->id,
            'no_invoice' => 'INV-BULK-1',
            'periode' => '2026-11',
            'tanggal_tagihan' => '2026-11-01',
            'jatuh_tempo' => '2026-11-10',
            'akhir_masa_tenggang' => '2026-11-17',
            'total_tagihan' => 150000,
            'status' => 'belum_bayar',
        ]);

        $this->actingAs($this->admin)->post(route('admin.pelanggan.bulk'), [
            'action' => 'isolate',
            'ids' => [$first->id, $second->id],
        ])->assertRedirect();

        $this->assertSame('isolated', $first->refresh()->status);
        $this->assertSame('isolated', $second->refresh()->status);

        $this->actingAs($this->admin)->post(route('admin.pelanggan.bulk'), [
            'action' => 'remind',
            'ids' => [$first->id],
        ])->assertRedirect();

        $this->assertSame(1, PengingatTagihan::where('jenis_pengingat', 'manual_bulk')->count());
    }
}
