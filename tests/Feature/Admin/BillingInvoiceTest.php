<?php

namespace Tests\Feature\Admin;

use App\Models\Langganan;
use App\Models\PaymentGateway;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use App\Support\BillingInvoiceRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Billing & Invoice sekarang membaca DB kanonik (`tagihan`), bukan
 * `billing-mock.json` + sesi. Test ini menjaga jalur DB tersebut.
 */
class BillingInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin());
    }

    private function admin(): User
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'super_admin',
            'label' => 'Super Administrator',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create(['name' => 'Admin Uji Billing']);
        DB::table('users')->where('id', $user->id)->update(['role_id' => $roleId]);

        return $user->fresh();
    }

    private function paket(int $harga = 150000): int
    {
        return DB::table('paket_internet')->insertGetId([
            'kode_paket' => 'HOME-20',
            'nama_paket' => 'KiNet Home 20',
            'download_mbps' => 20,
            'upload_mbps' => 20,
            'harga' => $harga,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function pelanggan(string $kode = 'CST-0001', string $nama = 'Budi Santoso', string $status = 'aktif'): Pelanggan
    {
        return Pelanggan::create([
            'kode_pelanggan' => $kode,
            'nama_pelanggan' => $nama,
            'no_hp' => '081200000001',
            'alamat_pasang' => 'Jl. Uji No. 1',
            'status' => $status,
        ]);
    }

    private function langganan(Pelanggan $pelanggan, int $paketId, string $status = 'aktif', string $tanggalAktivasi = '2026-01-05'): Langganan
    {
        return Langganan::create([
            'pelanggan_id' => $pelanggan->id,
            'paket_internet_id' => $paketId,
            'tanggal_aktivasi' => $tanggalAktivasi,
            'hari_aktivasi' => 5,
            'harga_snapshot' => 150000,
            'status' => $status,
            'pppoe_username' => 'pppoe-'.$pelanggan->id,
        ]);
    }

    private function tagihan(Pelanggan $pelanggan, Langganan $langganan, array $overrides = []): Tagihan
    {
        $tagihan = Tagihan::create(array_merge([
            'pelanggan_id' => $pelanggan->id,
            'langganan_id' => $langganan->id,
            'no_invoice' => 'INV-202610-0001',
            'periode' => '2026-10',
            'tipe' => 'bulanan',
            'tanggal_tagihan' => '2026-10-01',
            'jatuh_tempo' => '2026-10-10',
            'akhir_masa_tenggang' => '2026-10-17',
            'subtotal' => 150000,
            'diskon' => 0,
            'biaya_admin' => 0,
            'ppn' => 0,
            'total_tagihan' => 150000,
            'total_dibayar' => 0,
            'status' => 'belum_bayar',
        ], $overrides));

        $tagihan->detail()->create([
            'deskripsi' => 'Langganan Internet KiNet Home 20 - Oktober 2026',
            'qty' => 1,
            'harga_satuan' => 150000,
            'subtotal' => 150000,
        ]);

        return $tagihan;
    }

    public function test_index_renders_invoices_from_database(): void
    {
        $paketId = $this->paket();
        $pelanggan = $this->pelanggan();
        $this->tagihan($pelanggan, $this->langganan($pelanggan, $paketId), ['jatuh_tempo' => now()->addDays(5)->toDateString()]);

        $response = $this->get(route('admin.billing.index'));

        $response->assertOk();
        $response->assertSee('INV-202610-0001');
        $response->assertSee('Budi Santoso');
    }

    public function test_empty_database_shows_no_mock_invoices(): void
    {
        $repository = $this->app->make(BillingInvoiceRepository::class);

        $this->assertSame(0, $repository->all()->count());

        $response = $this->get(route('admin.billing.index'));

        $response->assertOk();
        $response->assertDontSee('INV-202610-0082');
    }

    public function test_filter_by_status_uses_database_statuses(): void
    {
        $paketId = $this->paket();
        $pelanggan = $this->pelanggan();
        $langganan = $this->langganan($pelanggan, $paketId);

        $this->tagihan($pelanggan, $langganan, [
            'no_invoice' => 'INV-202608-0001',
            'periode' => '2026-08',
            'jatuh_tempo' => now()->subDays(40)->toDateString(),
            'status' => 'belum_bayar',
        ]);
        $this->tagihan($pelanggan, $langganan, [
            'no_invoice' => 'INV-202609-0001',
            'periode' => '2026-09',
            'jatuh_tempo' => now()->subDays(2)->toDateString(),
            'status' => 'lunas',
            'metode_bayar' => 'transfer',
            'paid_at' => now(),
        ]);

        $repository = $this->app->make(BillingInvoiceRepository::class);

        $overdue = $repository->filter(['status' => 'overdue']);
        $this->assertCount(1, $overdue);
        $this->assertSame('overdue', $repository->effectiveStatus($overdue->first()));

        $paid = $repository->filter(['status' => 'paid']);
        $this->assertCount(1, $paid);
        $this->assertSame('paid', $paid->first()['status']);
    }

    public function test_filter_by_search_matches_invoice_and_customer(): void
    {
        $paketId = $this->paket();
        $pelanggan = $this->pelanggan('CST-0002', 'Maya Fitriani');
        $this->tagihan($pelanggan, $this->langganan($pelanggan, $paketId), ['no_invoice' => 'INV-202611-0091']);

        $repository = $this->app->make(BillingInvoiceRepository::class);

        $this->assertSame('Maya Fitriani', $repository->filter(['q' => 'maya'])->first()['nama']);
        $this->assertSame('INV-202611-0091', $repository->filter(['q' => 'INV-202611-0091'])->first()['no_invoice']);
    }

    public function test_generate_batch_creates_database_invoices(): void
    {
        $paketId = $this->paket();
        $pelanggan = $this->pelanggan();
        $this->langganan($pelanggan, $paketId);

        $repository = $this->app->make(BillingInvoiceRepository::class);
        $result = $repository->generateBatch('2026-11', '2026-11-01', '2026-11-10', 'all', true);

        $this->assertSame(1, $result['created']);
        $this->assertSame(1, Tagihan::query()->count());

        $tagihan = Tagihan::query()->firstOrFail();
        $this->assertSame('belum_bayar', $tagihan->status);
        $this->assertStringStartsWith('INV-', $tagihan->no_invoice);
        $this->assertSame('2026-11', $tagihan->periode);

        // Menjalankan ulang periode yang sama tidak menggandakan tagihan.
        $again = $repository->generateBatch('2026-11', '2026-11-01', '2026-11-10', 'all', true);
        $this->assertSame(0, $again['created']);
        $this->assertSame(1, Tagihan::query()->count());
    }

    public function test_record_payment_writes_payment_row_and_marks_invoice_paid(): void
    {
        $paketId = $this->paket();
        $pelanggan = $this->pelanggan();
        $tagihan = $this->tagihan($pelanggan, $this->langganan($pelanggan, $paketId));

        $repository = $this->app->make(BillingInvoiceRepository::class);
        $updated = $repository->recordPayment($tagihan->no_invoice, 'transfer', 'uji');

        $this->assertSame('paid', $updated['status']);
        $this->assertSame('transfer', $updated['metode_pembayaran']);
        $this->assertNotNull($updated['tanggal_bayar']);

        $this->assertSame('lunas', $tagihan->fresh()->status);
        $this->assertSame(1, Pembayaran::query()->where('status', 'berhasil')->count());
    }

    public function test_create_manual_invoice_stores_items_and_totals(): void
    {
        $paketId = $this->paket();
        $pelanggan = $this->pelanggan();

        Langganan::create([
            'pelanggan_id' => $pelanggan->id,
            'paket_internet_id' => $paketId,
            'tanggal_aktivasi' => '2026-01-05',
            'hari_aktivasi' => 5,
            'harga_snapshot' => 150000,
            'status' => 'aktif',
        ]);

        $repository = $this->app->make(BillingInvoiceRepository::class);
        $invoice = $repository->createManual([
            'no_cst' => $pelanggan->kode_pelanggan,
            'tipe' => 'psb',
            'tanggal_terbit' => '2026-11-01',
            'tanggal_jatuh_tempo' => '2026-11-10',
            'periode' => '2026-11',
            'items' => [['nama' => 'Instalasi baru', 'qty' => 1, 'harga' => 250000]],
            'diskon' => 50000,
            'biaya_admin' => 0,
            'ppn_enabled' => true,
        ]);

        $this->assertSame('unpaid', $invoice['status']);
        $this->assertSame(250000.0, $invoice['subtotal']);
        $this->assertSame(27500.0, $invoice['ppn']);
        $this->assertSame(227500.0, $invoice['total']);
        $this->assertSame('Instalasi baru', $invoice['items'][0]['nama']);
        $this->assertSame(1, Tagihan::query()->count());
    }

    public function test_manual_invoice_without_subscription_is_rejected(): void
    {
        $paketId = $this->paket();
        $pelanggan = $this->pelanggan();

        $this->expectException(ValidationException::class);

        $this->app->make(BillingInvoiceRepository::class)->createManual([
            'no_cst' => $pelanggan->kode_pelanggan,
            'tipe' => 'tambahan',
            'tanggal_terbit' => '2026-11-01',
            'tanggal_jatuh_tempo' => '2026-11-10',
            'items' => [['nama' => 'Biaya tambahan', 'qty' => 1, 'harga' => 10000]],
        ]);
    }

    public function test_pay_route_records_payment(): void
    {
        $paketId = $this->paket();
        $pelanggan = $this->pelanggan();
        $tagihan = $this->tagihan($pelanggan, $this->langganan($pelanggan, $paketId));

        $response = $this->post(route('admin.billing.payment', $tagihan->no_invoice), [
            'metode' => 'cash',
            'catatan' => 'pembayaran tunai',
        ]);

        $response->assertRedirect(route('admin.billing.index'));
        $this->assertSame('lunas', $tagihan->fresh()->status);
    }

    public function test_pay_route_settles_matching_pending_intent_instead_of_creating_duplicate(): void
    {
        $paketId = $this->paket();
        $pelanggan = $this->pelanggan();
        $tagihan = $this->tagihan($pelanggan, $this->langganan($pelanggan, $paketId));

        $gateway = PaymentGateway::create([
            'provider' => 'midtrans',
            'nama_kanal' => 'Midtrans QRIS',
            'konfigurasi' => ['methods' => ['qris']],
            'is_active' => true,
        ]);

        $intent = Pembayaran::create([
            'tagihan_id' => $tagihan->id,
            'payment_gateway_id' => $gateway->id,
            'metode' => 'qris',
            'nominal' => 150000,
            'idempotency_key' => 'intent-pending-1',
            'kadaluarsa_at' => now()->addDay(),
            'status' => 'pending',
        ]);

        $this->post(route('admin.billing.payment', $tagihan->no_invoice), [
            'metode' => 'cash',
            'catatan' => 'dibayar di kantor',
        ])->assertRedirect(route('admin.billing.index'));

        $this->assertSame(1, Pembayaran::query()->where('tagihan_id', $tagihan->id)->count());

        $settled = $intent->fresh();
        $this->assertSame('berhasil', $settled->status);
        $this->assertSame($gateway->id, $settled->payment_gateway_id);
        $this->assertNotNull($settled->dibayar_at);
        $this->assertSame('dibayar di kantor', $settled->provider_payload['catatan']);
        $this->assertSame('lunas', $tagihan->fresh()->status);
    }

    public function test_pay_route_creates_new_payment_when_pending_intent_amount_differs(): void
    {
        $paketId = $this->paket();
        $pelanggan = $this->pelanggan();
        $tagihan = $this->tagihan($pelanggan, $this->langganan($pelanggan, $paketId));

        $partial = Pembayaran::create([
            'tagihan_id' => $tagihan->id,
            'metode' => 'qris',
            'nominal' => 50000,
            'idempotency_key' => 'intent-pending-2',
            'kadaluarsa_at' => now()->addDay(),
            'status' => 'pending',
        ]);

        $this->post(route('admin.billing.payment', $tagihan->no_invoice), [
            'metode' => 'cash',
        ])->assertRedirect(route('admin.billing.index'));

        $this->assertSame(2, Pembayaran::query()->where('tagihan_id', $tagihan->id)->count());
        $this->assertSame('pending', $partial->fresh()->status);
        $this->assertSame(1, Pembayaran::query()->where('tagihan_id', $tagihan->id)->where('status', 'berhasil')->count());
    }

    public function test_void_keeps_invoice_and_records_reason(): void
    {
        $paketId = $this->paket();
        $pelanggan = $this->pelanggan();
        $tagihan = $this->tagihan($pelanggan, $this->langganan($pelanggan, $paketId));

        $this->delete(route('admin.billing.void', $tagihan->no_invoice), ['alasan' => 'salah input'])
            ->assertRedirect(route('admin.billing.index'));

        $fresh = $tagihan->fresh();
        $this->assertSame('dibatalkan', $fresh->status);
        $this->assertSame('salah input', $fresh->void_reason);
        $this->assertNotNull($fresh->voided_at);
    }

    public function test_export_csv(): void
    {
        $response = $this->get(route('admin.billing.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
    }
}
