<?php

namespace Tests\Feature\Admin;

use App\Domain\Billing\Services\InvoiceDocumentService;
use App\Domain\Billing\Services\PaymentGatewayRegistry;
use App\Models\Invoice;
use App\Models\Langganan;
use App\Models\PaymentGateway;
use App\Models\Pelanggan;
use App\Models\PengingatTagihan;
use App\Models\Tagihan;
use App\Models\User;
use App\Support\BillingInvoiceRepository;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PaymentGatewaySeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Tabel pendukung Agent A: `invoice` (dokumen), `payment_gateway` (kanal),
 * `pengingat_tagihan` (riwayat pengingat).
 */
class BillingSupportingTablesTest extends TestCase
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

        $user = User::factory()->create(['name' => 'Admin Uji Pendukung']);
        DB::table('users')->where('id', $user->id)->update(['role_id' => $roleId]);

        return $user->fresh();
    }

    private function invoiceWithSubscription(): array
    {
        $paketId = DB::table('paket_internet')->insertGetId([
            'kode_paket' => 'HOME-20',
            'nama_paket' => 'KiNet Home 20',
            'download_mbps' => 20,
            'upload_mbps' => 20,
            'harga' => 150000,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pelanggan = Pelanggan::create([
            'kode_pelanggan' => 'CST-0001',
            'nama_pelanggan' => 'Budi Santoso',
            'no_hp' => '081200000001',
            'alamat_pasang' => 'Jl. Uji No. 1',
            'status' => 'aktif',
        ]);

        $langganan = Langganan::create([
            'pelanggan_id' => $pelanggan->id,
            'paket_internet_id' => $paketId,
            'tanggal_aktivasi' => '2026-01-05',
            'hari_aktivasi' => 5,
            'harga_snapshot' => 150000,
            'status' => 'aktif',
        ]);

        $tagihan = Tagihan::create([
            'pelanggan_id' => $pelanggan->id,
            'langganan_id' => $langganan->id,
            'no_invoice' => 'INV-202611-0001',
            'periode' => '2026-11',
            'tipe' => 'bulanan',
            'tanggal_tagihan' => '2026-11-01',
            'jatuh_tempo' => '2026-11-10',
            'akhir_masa_tenggang' => '2026-11-17',
            'subtotal' => 150000,
            'diskon' => 0,
            'biaya_admin' => 0,
            'ppn' => 0,
            'total_tagihan' => 150000,
            'total_dibayar' => 0,
            'status' => 'belum_bayar',
        ]);

        $tagihan->detail()->create([
            'deskripsi' => 'Langganan Internet KiNet Home 20 - November 2026',
            'qty' => 1,
            'harga_satuan' => 150000,
            'subtotal' => 150000,
        ]);

        return [$pelanggan, $langganan, $tagihan];
    }

    public function test_generate_batch_writes_invoice_document_without_snapshot(): void
    {
        $this->invoiceWithSubscription();
        Tagihan::query()->delete();

        $repository = $this->app->make(BillingInvoiceRepository::class);
        $repository->generateBatch('2026-11', '2026-11-01', '2026-11-10', 'all', true);

        $tagihan = Tagihan::query()->firstOrFail();
        $document = Invoice::query()->firstOrFail();

        $this->assertSame($tagihan->id, $document->tagihan_id);
        $this->assertSame($tagihan->no_invoice, $document->nomor_invoice);
        $this->assertSame('terbit', $document->status);
        $this->assertNotNull($document->tanggal_terbit);
        $this->assertNull($document->file_pdf);

        // Nilai uang/item hanya di tagihan/tagihan_detail; tidak ada snapshot.
        $this->assertFalse(Schema::hasColumn('invoice', 'snapshot_data'));
        $this->assertSame(150000.0, (float) $tagihan->total_tagihan);
        $this->assertCount(1, $tagihan->detail);
    }

    public function test_issue_sets_first_issue_time_and_reissue_keeps_it(): void
    {
        [, , $tagihan] = $this->invoiceWithSubscription();

        // Waktu pembuatan tagihan sengaja dimundurkan: tanggal terbit tidak
        // boleh ikut nilai ini.
        $tagihan->forceFill(['created_at' => now()->subDays(10)])->save();

        $documents = $this->app->make(InvoiceDocumentService::class);

        $first = $documents->issue($tagihan);
        $firstIssuedAt = $first->tanggal_terbit;

        $this->assertTrue($firstIssuedAt->gte(now()->subMinute()));
        $this->assertNotSame(
            $tagihan->fresh()->created_at->toDateTimeString(),
            $firstIssuedAt->toDateTimeString(),
        );

        $this->travel(3)->days();
        $rerun = $documents->issue($tagihan->fresh());

        $this->assertSame(1, Invoice::query()->count());
        $this->assertSame($firstIssuedAt->toDateTimeString(), $rerun->tanggal_terbit->toDateTimeString());
        $this->assertSame('terbit', $rerun->status);
    }

    public function test_issue_rejects_voided_document(): void
    {
        [, , $tagihan] = $this->invoiceWithSubscription();

        $documents = $this->app->make(InvoiceDocumentService::class);
        $documents->issue($tagihan);
        $documents->void($tagihan);

        try {
            $documents->issue($tagihan->fresh());
            $this->fail('Issue ulang dokumen batal seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sudah dibatalkan', $e->getMessage());
        }

        $document = Invoice::query()->firstOrFail();
        $this->assertSame('batal', $document->status);
    }

    public function test_void_marks_invoice_document_cancelled(): void
    {
        [, , $tagihan] = $this->invoiceWithSubscription();

        $repository = $this->app->make(BillingInvoiceRepository::class);
        $repository->createManual([
            'no_cst' => 'CST-0001',
            'tipe' => 'tambahan',
            'tanggal_terbit' => '2026-11-02',
            'tanggal_jatuh_tempo' => '2026-11-12',
            'periode' => '2026-12',
            'items' => [['nama' => 'Biaya tambahan', 'qty' => 1, 'harga' => 25000]],
        ]);

        $manual = Tagihan::query()->where('periode', '2026-12')->firstOrFail();
        $this->assertDatabaseHas('invoice', ['tagihan_id' => $manual->id, 'status' => 'terbit']);

        $repository->void($manual->no_invoice, 'salah input');
        $this->assertDatabaseHas('invoice', ['tagihan_id' => $manual->id, 'status' => 'batal']);

        // Tagihan tanpa dokumen (dibuat langsung di DB) tetap bisa di-void;
        // void tidak membuat dokumen palsu, jadi jumlah dokumen tidak berubah.
        $repository->void($tagihan->no_invoice, 'uji');
        $this->assertSame(1, Invoice::query()->count());
        $this->assertSame(1, Invoice::query()->where('status', 'batal')->count());
        $this->assertSame('dibatalkan', $tagihan->fresh()->status);
    }

    public function test_whatsapp_reminder_writes_pengingat_tagihan_row(): void
    {
        [, , $tagihan] = $this->invoiceWithSubscription();

        $repository = $this->app->make(BillingInvoiceRepository::class);
        $repository->markWaSent($tagihan->no_invoice, 'h3');

        $reminder = PengingatTagihan::query()->firstOrFail();
        $this->assertSame($tagihan->id, $reminder->tagihan_id);
        $this->assertSame('whatsapp', $reminder->kanal);
        $this->assertSame('081200000001', $reminder->tujuan);
        $this->assertSame('h3', $reminder->jenis_pengingat);
        $this->assertSame('sent', $reminder->status);
        $this->assertNotNull($reminder->dikirim_at);
    }

    public function test_reminder_endpoint_records_channel_history(): void
    {
        [, , $tagihan] = $this->invoiceWithSubscription();

        $this->post(route('admin.billing.wa'), [
            'no_invoice' => $tagihan->no_invoice,
            'template' => 'overdue',
        ])->assertRedirect(route('admin.billing.index'));

        $this->assertDatabaseHas('pengingat_tagihan', [
            'tagihan_id' => $tagihan->id,
            'kanal' => 'whatsapp',
            'jenis_pengingat' => 'overdue',
            'status' => 'sent',
        ]);
    }

    public function test_database_seeder_fills_default_channels_on_empty_table(): void
    {
        $this->assertSame(0, PaymentGateway::query()->count());

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, PaymentGateway::query()->count());
        $this->assertSame(
            ['Midtrans QRIS', 'Midtrans Virtual Account', 'Transfer Manual / Cash'],
            PaymentGateway::query()->orderBy('nama_kanal')->pluck('nama_kanal')->all(),
        );
        $this->assertSame(3, PaymentGateway::query()->where('is_active', true)->count());
    }

    public function test_database_seeder_never_overwrites_operator_configuration(): void
    {
        $this->seed(PaymentGatewaySeeder::class);

        $qris = PaymentGateway::query()->where('nama_kanal', 'Midtrans QRIS')->firstOrFail();
        $qris->update([
            'nama_kanal' => 'QRIS BCA (operator)',
            'is_active' => false,
            'konfigurasi' => ['methods' => ['qris'], 'merchant' => 'operator-123'],
            'credential_encrypted' => 'enc:operator',
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, PaymentGateway::query()->count());
        $qris->refresh();
        $this->assertSame('QRIS BCA (operator)', $qris->nama_kanal);
        $this->assertFalse($qris->is_active);
        $this->assertSame('operator-123', $qris->konfigurasi['merchant']);
        $this->assertSame('enc:operator', $qris->credential_encrypted);
    }

    public function test_database_seeder_leaves_partially_configured_table_alone(): void
    {
        // Operator sengaja hanya menyisakan satu kanal (dua lainnya dihapus).
        $this->seed(PaymentGatewaySeeder::class);
        PaymentGateway::query()->where('nama_kanal', '!=', 'Transfer Manual / Cash')->delete();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, PaymentGateway::query()->count());
        $this->assertSame('Transfer Manual / Cash', PaymentGateway::query()->value('nama_kanal'));
    }

    public function test_gateway_seeder_creates_channels_idempotently(): void
    {
        $this->seed(PaymentGatewaySeeder::class);
        $this->seed(PaymentGatewaySeeder::class);

        $this->assertSame(3, PaymentGateway::query()->count());
        $this->assertSame(2, PaymentGateway::query()->where('provider', 'midtrans')->count());
        $this->assertTrue(PaymentGateway::query()->firstOrFail()->is_active);
    }

    public function test_registry_resolves_active_channel_per_method(): void
    {
        $this->seed(PaymentGatewaySeeder::class);

        $registry = $this->app->make(PaymentGatewayRegistry::class);

        $this->assertSame('Midtrans QRIS', $registry->activeFor('qris')?->nama_kanal);
        $this->assertSame('Midtrans Virtual Account', $registry->activeFor('virtual_account')?->nama_kanal);
        $this->assertSame('Transfer Manual / Cash', $registry->activeFor('transfer_manual')?->nama_kanal);
        $this->assertNull($registry->activeFor('bitcoin'));

        PaymentGateway::query()->update(['is_active' => false]);
        $this->assertNull($registry->activeFor('qris'));
    }

    public function test_billing_payment_links_active_gateway(): void
    {
        $this->seed(PaymentGatewaySeeder::class);
        [, , $tagihan] = $this->invoiceWithSubscription();

        $repository = $this->app->make(BillingInvoiceRepository::class);
        $repository->recordPayment($tagihan->no_invoice, 'midtrans');

        $payment = DB::table('pembayaran')->first();
        $qris = PaymentGateway::query()->where('nama_kanal', 'Midtrans QRIS')->firstOrFail();

        $this->assertSame($qris->id, (int) $payment->payment_gateway_id);
        $this->assertSame('qris', $payment->metode);
    }
}
