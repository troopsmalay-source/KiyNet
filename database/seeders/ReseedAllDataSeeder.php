<?php

namespace Database\Seeders;

use App\Models\Langganan;
use App\Models\Mitra;
use App\Models\PaketInternet;
use App\Models\Pelanggan;
use App\Models\Tagihan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reseed data modul (pelanggan, langganan, tagihan+anak, invoice, pajak)
 * dengan data demo yang tersinkron ke database.
 *
 * TIDAK menyentuh master/referensi: mitra, paket_internet, cabang, users,
 * tax_categories, payment_gateway, routers. Aman dijalankan berulang
 * (wipe modul dulu, lalu isi ulang).
 *
 * Undo: restore dump PostgreSQL di database/backups/ (lihat laporan).
 */
class ReseedAllDataSeeder extends Seeder
{
    private const PER_PARTNER = 15;

    private const LANGSUNG = 10;

    private const PERIOD = '2026-11';

    /** @var array<int, list<string>> nama depan untuk variasi */
    private const NAMA = [
        'Andi', 'Budi', 'Citra', 'Dewi', 'Eko', 'Fitri', 'Gilang', 'Hesti', 'Indra', 'Joko',
        'Kartika', 'Lukman', 'Maya', 'Nanda', 'Oka', 'Putri', 'Reza', 'Sari', 'Tono', 'Umi',
        'Vina', 'Wawan', 'Yanti', 'Zaki', 'Adi', 'Bagus', 'Dimas', 'Eka', 'Fajar', 'Gita',
        'Hana', 'Iwan', 'Jihan', 'Kiki', 'Laras', 'Mira', 'Nita', 'Oscar', 'Rina', 'Sinta',
        'Tari', 'Udin', 'Vera', 'Wulan', 'Yoga', 'Zahra', 'Arif', 'Bella', 'Candra', 'Dian',
        'Erwin', 'Farah', 'Gunawan', 'Hilda', 'Iqbal',
    ];

    private const NAMA_BELAKANG = [
        'Saputra', 'Lestari', 'Santoso', 'Putri', 'Hidayat', 'Ramadhan', 'Pratama', 'Wijaya',
        'Nugroho', 'Siregar', 'Nasution', 'Harahap', 'Sitompul', 'Ginting', 'Sitorus', 'Panjaitan',
        'Lubis', 'Syahputra', 'Maulana', 'Permata',
    ];

    private int $seq = 0;

    private int $invSeq = 0;

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->wipeModuleData();

            $pakets = PaketInternet::query()->where('is_active', true)->orderBy('id')->get();
            if ($pakets->isEmpty()) {
                $this->command?->warn('Tidak ada paket aktif; lewati seeding pelanggan.');
                return;
            }

            $mitras = Mitra::query()->where('status', 'aktif')->whereNull('deleted_at')->orderBy('id')->get();

            foreach ($mitras as $mitra) {
                for ($i = 0; $i < self::PER_PARTNER; $i++) {
                    $this->seedCustomer($mitra->id, $pakets);
                }
            }

            for ($i = 0; $i < self::LANGSUNG; $i++) {
                $this->seedCustomer(null, $pakets);
            }

            $this->rebuildTaxSubmissions($mitras->pluck('id')->all());
        });
    }

    private function wipeModuleData(): void
    {
        // Urutan mengikuti FK: anak dulu, induk belakangan.
        DB::table('invoice_access_tokens')->delete();
        DB::table('invoice')->delete();
        DB::table('tagihan_detail')->delete();
        DB::table('pembayaran')->delete();
        DB::table('pengingat_tagihan')->delete();
        DB::table('subscription_events')->delete();
        DB::table('pelanggan_router')->delete();
        DB::table('tagihan')->delete();
        DB::table('langganan')->delete();
        DB::table('pelanggan')->delete();
        DB::table('tax_submissions')->delete();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PaketInternet>  $pakets
     */
    private function seedCustomer(?int $mitraId, $pakets): void
    {
        $this->seq++;
        $kode = 'KN-'.str_pad((string) $this->seq, 5, '0', STR_PAD_LEFT);

        // Distribusi status: mayoritas aktif, sebagian isolated/suspend/lead.
        $roll = $this->seq % 15;
        $status = match (true) {
            $roll === 0 => 'lead',
            $roll === 1, $roll === 2 => 'isolated',
            $roll === 3 => 'suspend',
            default => 'active',
        };

        $nama = self::NAMA[($this->seq - 1) % count(self::NAMA)].' '.self::NAMA_BELAKANG[($this->seq - 1) % count(self::NAMA_BELAKANG)];
        $hp = '08'.str_pad((string) (13000000 + $this->seq * 7), 10, '0', STR_PAD_LEFT);

        $pelanggan = Pelanggan::create([
            'mitra_id' => $mitraId,
            'kode_pelanggan' => $kode,
            'nama_pelanggan' => $nama,
            'no_hp' => $hp,
            'whatsapp' => $hp,
            'email' => Str::slug($nama, '.').'@example.test',
            'alamat_pasang' => 'Jl. Demo No. '.$this->seq.', '.($mitraId ? 'Area Mitra' : 'Area Langsung'),
            'status' => $status,
        ]);

        $paket = $pakets[($this->seq - 1) % $pakets->count()];
        $aktivasi = Carbon::now()->subDays(($this->seq % 40) + 5)->startOfDay();
        $langgananStatus = $status === 'lead' ? 'menunggu' : ($status === 'suspend' ? 'ditangguhkan' : 'aktif');

        $langganan = Langganan::create([
            'pelanggan_id' => $pelanggan->id,
            'paket_internet_id' => $paket->id,
            'tanggal_aktivasi' => $aktivasi->toDateString(),
            'hari_aktivasi' => $aktivasi->day,
            'tanggal_jatuh_tempo' => $aktivasi->copy()->addMonth()->toDateString(),
            'masa_tenggang_hari' => 7,
            'harga_snapshot' => $paket->harga,
            'status' => $langgananStatus,
            'pppoe_username' => $langgananStatus === 'aktif' ? Str::slug($nama, '.').'.'.$this->seq : null,
            'profile_router' => 'paket-'.$paket->id,
        ]);

        // Lead (belum aktivasi) tidak dibuatkan tagihan.
        if ($langgananStatus === 'menunggu') {
            return;
        }

        $this->seedInvoice($pelanggan, $langganan, $paket, $status);
    }

    private function seedInvoice(Pelanggan $pelanggan, Langganan $langganan, PaketInternet $paket, string $custStatus): void
    {
        $this->invSeq++;
        $total = (float) $paket->harga;

        // Status tagihan mengikuti status pelanggan + variasi pembayaran.
        $paidRoll = $this->invSeq % 10;
        if ($custStatus === 'active') {
            [$status, $dibayar] = match (true) {
                $paidRoll <= 5 => ['lunas', $total],
                $paidRoll <= 8 => ['belum_bayar', 0.0],
                default => ['sebagian', floor($total / 2)],
            };
        } else {
            [$status, $dibayar] = ['belum_bayar', 0.0];
        }

        $jatuhTempo = Carbon::now()->addDays($status === 'belum_bayar' ? -5 : 10)->startOfDay();

        $tagihan = Tagihan::create([
            'pelanggan_id' => $pelanggan->id,
            'langganan_id' => $langganan->id,
            'no_invoice' => 'INV-'.str_replace('-', '', self::PERIOD).'-'.str_pad((string) $this->invSeq, 4, '0', STR_PAD_LEFT),
            'periode' => self::PERIOD,
            'tipe' => 'bulanan',
            'tanggal_tagihan' => Carbon::now()->startOfMonth()->toDateString(),
            'jatuh_tempo' => $jatuhTempo->toDateString(),
            'akhir_masa_tenggang' => $jatuhTempo->copy()->addDays(7)->toDateString(),
            'subtotal' => $total,
            'diskon' => 0,
            'denda' => 0,
            'biaya_admin' => 0,
            'ppn' => 0,
            'total_tagihan' => $total,
            'total_dibayar' => $dibayar,
            'status' => $status,
            'metode_bayar' => $status === 'lunas' ? 'transfer_manual' : null,
            'paid_at' => $status === 'lunas' ? Carbon::now()->subDays(2) : null,
        ]);

        $tagihan->detail()->create([
            'deskripsi' => 'Langganan Internet '.$paket->nama_paket.' - '.self::PERIOD,
            'qty' => 1,
            'harga_satuan' => $total,
            'subtotal' => $total,
        ]);

        DB::table('invoice')->insert([
            'tagihan_id' => $tagihan->id,
            'nomor_invoice' => $tagihan->no_invoice,
            'status' => 'terbit',
            'tanggal_terbit' => Carbon::now()->startOfMonth(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($dibayar > 0) {
            DB::table('pembayaran')->insert([
                'tagihan_id' => $tagihan->id,
                'payment_gateway_id' => 1,
                'metode' => 'transfer_manual',
                'nominal' => $dibayar,
                'dibayar_at' => Carbon::now()->subDays(2),
                'status' => 'berhasil',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Bangun ulang pajak per mitra per periode dari nilai tagihan asli.
     *
     * @param  list<int>  $mitraIds
     */
    private function rebuildTaxSubmissions(array $mitraIds): void
    {
        if ($mitraIds === []) {
            return;
        }

        $ppn = DB::table('tax_categories')->where('code', 'PPN')->first();
        if ($ppn === null) {
            return;
        }

        $rows = DB::table('tagihan')
            ->join('pelanggan', 'pelanggan.id', '=', 'tagihan.pelanggan_id')
            ->whereIn('pelanggan.mitra_id', $mitraIds)
            ->selectRaw('pelanggan.mitra_id as mitra_id, tagihan.periode as periode, sum(tagihan.total_tagihan) as gross')
            ->groupBy('pelanggan.mitra_id', 'tagihan.periode')
            ->get();

        foreach ($rows as $row) {
            $gross = (float) $row->gross;
            $tax = (int) floor($gross * ((int) $ppn->rate_basis_points) / 10000);

            DB::table('tax_submissions')->insert([
                'mitra_id' => $row->mitra_id,
                'tax_category_id' => $ppn->id,
                'period' => $row->periode,
                'gross_amount_idr' => $gross,
                'tax_amount_idr' => $tax,
                'status' => 'draft',
                'notes' => 'Auto-generated dari tagihan periode '.$row->periode,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
