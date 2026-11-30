<?php

namespace App\Support;

use App\Domain\Billing\Services\InvoiceDocumentService;
use App\Domain\Billing\Services\PaymentGatewayRegistry;
use App\Models\ActivityLog;
use App\Models\Langganan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sumber data Billing & Invoice — DB kanonik (`tagihan`, `tagihan_detail`,
 * `pembayaran`).
 *
 * Sebelumnya kelas ini membaca `resources/data/billing-mock.json` dan menyimpan
 * perubahan di sesi. Sesuai keputusan Phase 0 (docs/REPO_AUDIT.md §7), tabel
 * `tagihan`/`tagihan_detail` adalah satu-satunya sumber kebenaran; mock hanya
 * fixture demo dan tidak lagi dipakai jalur ini.
 *
 * Bentuk data yang dikembalikan sengaja tetap array dengan kunci yang sama
 * seperti sebelumnya supaya view dan controller tidak perlu ditulis ulang.
 * Status DB (Bahasa Indonesia) dipetakan ke status layar (EN):
 * draft→draft, belum_bayar→unpaid, sebagian→pending, lunas→paid,
 * dibatalkan→void, dan `overdue` dihitung dari jatuh tempo.
 */
class BillingInvoiceRepository
{
    public const STATUSES = ['draft', 'unpaid', 'pending', 'paid', 'overdue', 'void'];

    public const LABEL_STATUS = [
        'draft' => 'Draft',
        'unpaid' => 'Unpaid',
        'pending' => 'Pending',
        'paid' => 'Paid',
        'overdue' => 'Overdue',
        'void' => 'Void / Refund',
    ];

    public const TIPE_LABEL = [
        'bulanan' => 'Bulanan',
        'psb' => 'Pasang Baru (PSB)',
        'perangkat' => 'Perangkat',
        'tambahan' => 'Biaya Tambahan',
    ];

    private const STATUS_TO_EN = [
        'draft' => 'draft',
        'belum_bayar' => 'unpaid',
        'sebagian' => 'pending',
        'lunas' => 'paid',
        'dibatalkan' => 'void',
    ];

    private const STATUS_TO_DB = [
        'draft' => 'draft',
        'unpaid' => 'belum_bayar',
        'pending' => 'sebagian',
        'paid' => 'lunas',
        'void' => 'dibatalkan',
    ];

    /** @var Collection<int, object>|null */
    private ?Collection $routerMap = null;

    public function __construct(
        private readonly InvoiceDocumentService $documents,
        private readonly PaymentGatewayRegistry $gateways,
    ) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function all(): Collection
    {
        return $this->applyMitraScope($this->query())->orderByDesc('no_invoice')->get()->map(fn (Tagihan $t) => $this->mapRow($t));
    }

    /**
     * Batasi tagihan ke pelanggan milik mitra yang login. Superadmin/admin
     * (central) melihat seluruh tagihan.
     */
    private function applyMitraScope(Builder $query): Builder
    {
        $user = auth()->user();

        if ($user === null || $user->isCentral()) {
            return $query;
        }

        return $query->whereHas('pelanggan', fn (Builder $p) => $p->where('mitra_id', (int) $user->mitra_id));
    }

    /**
     * Daftar id pelanggan milik mitra yang login. Null berarti central
     * (superadmin/admin) — tanpa pembatasan.
     *
     * @return array<int, int>|null
     */
    private function scopePelangganIds(): ?array
    {
        $user = auth()->user();

        if ($user === null || $user->isCentral()) {
            return null;
        }

        return Pelanggan::query()
            ->where('mitra_id', (int) $user->mitra_id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function filter(array $filters): Collection
    {
        $query = $this->applyMitraScope($this->query());
        $search = mb_strtolower(trim((string) ($filters['q'] ?? '')));

        if ($search !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';

            $query->where(function ($inner) use ($like): void {
                $inner->whereRaw('lower(no_invoice) like ?', [$like])
                    ->orWhereHas('pelanggan', function ($pelanggan) use ($like): void {
                        $pelanggan->whereRaw('lower(kode_pelanggan) like ?', [$like])
                            ->orWhereRaw('lower(nama_pelanggan) like ?', [$like])
                            ->orWhereRaw('lower(coalesce(no_hp, \'\')) like ?', [$like])
                            ->orWhereHas('mitra', function ($mitra) use ($like): void {
                                $mitra->whereRaw('lower(nama_mitra) like ?', [$like])
                                    ->orWhereRaw('lower(kode_mitra) like ?', [$like]);
                            });
                    });
            });
        }

        $status = (string) ($filters['status'] ?? '');

        if ($status === 'piutang') {
            // Pseudo-status metric tile: unpaid + overdue + pending (belum lunas).
            $query->whereIn('status', ['belum_bayar', 'sebagian']);
        } elseif ($status === 'bulan_ini') {
            $query->whereBetween('tanggal_tagihan', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ]);
        } elseif ($status === 'overdue') {
            // Belum dibayar dan sudah melewati jatuh tempo.
            $query->where('status', 'belum_bayar')->whereDate('jatuh_tempo', '<', now()->toDateString());
        } elseif ($status === 'unpaid') {
            // Belum dibayar tapi BELUM lewat jatuh tempo (yang lewat tempo masuk Overdue).
            $query->where('status', 'belum_bayar')->whereDate('jatuh_tempo', '>=', now()->toDateString());
        } elseif ($status === 'pending') {
            $query->where('status', 'sebagian');
        } elseif (isset(self::STATUS_TO_DB[$status])) {
            $query->where('status', self::STATUS_TO_DB[$status]);
        }

        if (filled($filters['tipe'] ?? null)) {
            $query->where('tipe', $filters['tipe']);
        }

        if (filled($filters['periode'] ?? null)) {
            $query->where('periode', $filters['periode']);
        }

        if (filled($filters['dari'] ?? null)) {
            $query->whereDate('tanggal_tagihan', '>=', $filters['dari']);
        }

        if (filled($filters['sampai'] ?? null)) {
            $query->whereDate('tanggal_tagihan', '<=', $filters['sampai']);
        }

        return $query->orderByDesc('no_invoice')->get()->map(fn (Tagihan $t) => $this->mapRow($t));
    }

    /**
     * Status efektif: belum_bayar yang melewati jatuh tempo menjadi overdue.
     *
     * @param  array<string, mixed>  $row
     */
    public function effectiveStatus(array $row): string
    {
        $status = (string) ($row['status'] ?? 'draft');

        if (in_array($status, ['paid', 'void', 'pending', 'draft'], true)) {
            return $status;
        }

        if ($status === 'unpaid' && ($row['tanggal_jatuh_tempo'] ?? '') < now()->toDateString()) {
            return 'overdue';
        }

        return $status;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $noInvoice): ?array
    {
        $tagihan = $this->query()->where('no_invoice', $noInvoice)->first();

        return $tagihan === null ? null : $this->mapRow($tagihan);
    }

    /**
     * Statistik ringkas untuk metric tiles + rekap piutang.
     *
     * @return array<string, mixed>
     */
    public function stats(): array
    {
        $today = now()->toDateString();
        $scopeIds = $this->scopePelangganIds();

        $activeQuery = DB::table('tagihan')->whereIn('status', ['belum_bayar', 'sebagian']);
        if ($scopeIds !== null) {
            $activeQuery->whereIn('pelanggan_id', $scopeIds);
        }
        $active = $activeQuery
            ->get(['pelanggan_id', 'status', 'total_tagihan', 'total_dibayar', 'jatuh_tempo']);

        $outstanding = $active->map(fn ($row) => max(0, (float) $row->total_tagihan - (float) $row->total_dibayar));
        $receivable = (float) $outstanding->sum();

        $aging = ['lt30' => 0.0, 'b3060' => 0.0, 'gt60' => 0.0];
        $overdueTotal = 0.0;
        $overdueCount = 0;

        foreach ($active as $index => $row) {
            $days = (int) now()->parse($today)->diffInDays(now()->parse($row->jatuh_tempo), false) * -1;
            $amount = (float) $outstanding[$index];

            if ($days <= 30) {
                $aging['lt30'] += $amount;
            } elseif ($days <= 60) {
                $aging['b3060'] += $amount;
            } else {
                $aging['gt60'] += $amount;
            }

            if ($row->status === 'belum_bayar' && $row->jatuh_tempo < $today) {
                $overdueTotal += $amount;
                $overdueCount++;
            }
        }

        $month = DB::table('tagihan')->whereBetween('tanggal_tagihan', [
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString(),
        ]);
        if ($scopeIds !== null) {
            $month->whereIn('pelanggan_id', $scopeIds);
        }

        $monthCount = (clone $month)->count();
        $monthTotal = (float) (clone $month)->sum('total_tagihan');

        $paidQuery = DB::table('tagihan')->where('status', 'lunas');
        if ($scopeIds !== null) {
            $paidQuery->whereIn('pelanggan_id', $scopeIds);
        }
        $paidCount = (clone $paidQuery)->count();
        $paidTotal = (float) (clone $paidQuery)->sum('total_tagihan');

        $issuedQuery = DB::table('tagihan')->where('status', '!=', 'draft');
        if ($scopeIds !== null) {
            $issuedQuery->whereIn('pelanggan_id', $scopeIds);
        }
        $issuedCount = $issuedQuery->count();
        $pending = DB::table('tagihan')->where('status', 'sebagian');
        if ($scopeIds !== null) {
            $pending->whereIn('pelanggan_id', $scopeIds);
        }
        $pendingCount = (clone $pending)->count();
        $pendingTotal = (float) (clone $pending)->sum('total_tagihan');

        $perWilayah = $active
            ->groupBy(fn ($row) => $this->wilayahFor((int) $row->pelanggan_id))
            ->map(fn (Collection $rows) => [
                'total' => (float) $rows->sum(fn ($row) => max(0, (float) $row->total_tagihan - (float) $row->total_dibayar)),
                'count' => $rows->count(),
            ])
            ->sortKeys();

        return [
            'piutang_total' => $receivable,
            'piutang_count' => $active->count(),
            'month_total' => $monthTotal,
            'month_count' => $monthCount,
            'paid_total' => $paidTotal,
            'paid_count' => $paidCount,
            'paid_ratio' => $issuedCount > 0 ? (int) round(($paidCount / $issuedCount) * 100) : 0,
            'overdue_total' => $overdueTotal,
            'overdue_count' => $overdueCount,
            'pending_total' => $pendingTotal,
            'pending_count' => $pendingCount,
            'aging' => $aging,
            'per_wilayah' => $perWilayah,
        ];
    }

    /**
     * Log mutasi pembayaran terbaru (pembayaran berhasil), terbaru dulu.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function recentPayments(int $limit = 10): Collection
    {
        $scopeIds = $this->scopePelangganIds();

        return Pembayaran::query()
            ->with(['tagihan.pelanggan'])
            ->where('status', 'berhasil')
            ->when($scopeIds !== null, fn ($q) => $q->whereHas(
                'tagihan',
                fn ($t) => $t->whereIn('pelanggan_id', $scopeIds),
            ))
            ->orderByDesc('dibayar_at')
            ->limit($limit)
            ->get()
            ->map(function (Pembayaran $payment): array {
                $tagihan = $payment->tagihan;

                return [
                    'no_invoice' => $tagihan?->no_invoice ?? '-',
                    'nama' => $tagihan?->pelanggan?->nama_pelanggan ?? '-',
                    'metode_pembayaran' => $tagihan?->metode_bayar ?? $this->methodLabel($payment->metode),
                    'tanggal_bayar' => ($payment->dibayar_at ?? $payment->created_at)?->toDateString() ?? now()->toDateString(),
                    'total' => (float) $payment->nominal,
                ];
            });
    }

    /**
     * Preview target generate massal: jumlah lembar & proyeksi nominal.
     *
     * @return array{count: int, total: float, targets: Collection<int, array<string, mixed>>}
     */
    public function previewBatch(string $periode, string $targetRouter, bool $prorata): array
    {
        $targets = $this->batchTargets($periode, $targetRouter, $prorata);

        return [
            'count' => $targets->count(),
            'total' => (float) $targets->sum('total'),
            'targets' => $targets,
        ];
    }

    /**
     * Generate tagihan massal untuk satu periode.
     *
     * @return array{created: int, total: float}
     */
    public function generateBatch(string $periode, string $tanggalTerbit, string $tanggalJatuhTempo, string $targetRouter, bool $prorata): array
    {
        $targets = $this->batchTargets($periode, $targetRouter, $prorata);
        $created = 0;
        $total = 0.0;

        DB::transaction(function () use ($targets, $periode, $tanggalTerbit, $tanggalJatuhTempo, &$created, &$total): void {
            foreach ($targets as $target) {
                $tagihan = Tagihan::create([
                    'pelanggan_id' => $target['pelanggan_id'],
                    'langganan_id' => $target['langganan_id'],
                    'no_invoice' => $this->nextInvoiceNumber(),
                    'periode' => $periode,
                    'tipe' => 'bulanan',
                    'tanggal_tagihan' => $tanggalTerbit,
                    'jatuh_tempo' => $tanggalJatuhTempo,
                    'akhir_masa_tenggang' => now()->parse($tanggalJatuhTempo)->addDays(7)->toDateString(),
                    'subtotal' => $target['total'],
                    'diskon' => 0,
                    'biaya_admin' => 0,
                    'ppn' => 0,
                    'total_tagihan' => $target['total'],
                    'total_dibayar' => 0,
                    'status' => 'belum_bayar',
                ]);

                $tagihan->detail()->create([
                    'deskripsi' => mb_substr($target['deskripsi'], 0, 200),
                    'qty' => 1,
                    'harga_satuan' => $target['total'],
                    'subtotal' => $target['total'],
                ]);

                $this->documents->issue($tagihan);

                $created++;
                $total += $target['total'];
            }
        });

        return ['created' => $created, 'total' => $total];
    }

    /**
     * Buat invoice manual multi-item.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createManual(array $data): array
    {
        $pelanggan = Pelanggan::query()->where('kode_pelanggan', $data['no_cst'])->first();

        if ($pelanggan === null) {
            throw ValidationException::withMessages(['no_cst' => 'Pelanggan dengan kode tersebut tidak ditemukan.']);
        }

        $langganan = Langganan::query()
            ->where('pelanggan_id', $pelanggan->id)
            ->orderByRaw("case when status = 'aktif' then 0 else 1 end")
            ->orderByDesc('id')
            ->first();

        if ($langganan === null) {
            throw ValidationException::withMessages([
                'no_cst' => 'Pelanggan ini belum punya langganan, jadi invoice belum bisa dibuat. Buat langganan lebih dulu.',
            ]);
        }

        $items = array_values(array_filter(
            $data['items'],
            fn (array $item) => ($item['nama'] ?? '') !== '' && (float) ($item['harga'] ?? 0) > 0,
        ));

        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (float) $item['harga'] * (int) $item['qty'];
        }

        $diskon = (float) ($data['diskon'] ?? 0);
        $biayaAdmin = (float) ($data['biaya_admin'] ?? 0);
        $ppn = ! empty($data['ppn_enabled']) ? floor($subtotal * 0.11) : 0.0;
        $total = max(0, $subtotal - $diskon + $biayaAdmin + $ppn);
        $periode = filled($data['periode'] ?? null) ? $data['periode'] : now()->format('Y-m');

        if (Tagihan::query()->where('langganan_id', $langganan->id)->where('periode', $periode)->exists()) {
            throw ValidationException::withMessages([
                'periode' => 'Invoice untuk langganan ini pada periode '.$periode.' sudah ada. Pilih periode lain.',
            ]);
        }

        $tagihan = DB::transaction(function () use ($data, $pelanggan, $langganan, $items, $subtotal, $diskon, $biayaAdmin, $ppn, $total, $periode): Tagihan {
            $tagihan = Tagihan::create([
                'pelanggan_id' => $pelanggan->id,
                'langganan_id' => $langganan->id,
                'no_invoice' => $this->nextInvoiceNumber(),
                'periode' => $periode,
                'tipe' => $data['tipe'],
                'tanggal_tagihan' => $data['tanggal_terbit'],
                'jatuh_tempo' => $data['tanggal_jatuh_tempo'],
                'akhir_masa_tenggang' => now()->parse($data['tanggal_jatuh_tempo'])->addDays((int) $langganan->masa_tenggang_hari)->toDateString(),
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'biaya_admin' => $biayaAdmin,
                'ppn' => $ppn,
                'total_tagihan' => $total,
                'total_dibayar' => 0,
                'status' => 'belum_bayar',
            ]);

            foreach ($items as $item) {
                $tagihan->detail()->create([
                    'deskripsi' => mb_substr((string) $item['nama'], 0, 200),
                    'qty' => (int) $item['qty'],
                    'harga_satuan' => (float) $item['harga'],
                    'subtotal' => (float) $item['harga'] * (int) $item['qty'],
                ]);
            }

            $this->documents->issue($tagihan);

            return $tagihan;
        });

        return $this->mapRow($this->query()->whereKey($tagihan->getKey())->firstOrFail());
    }

    /**
     * Catat pelunasan pembayaran.
     *
     * @return array<string, mixed>|null
     */
    public function recordPayment(string $noInvoice, string $metode, ?string $catatan = null): ?array
    {
        $tagihan = $this->query()->where('no_invoice', $noInvoice)->first();
        if ($tagihan === null || in_array($tagihan->status, ['lunas', 'dibatalkan'], true)) {
            return null;
        }

        $nominal = max(0, (float) $tagihan->total_tagihan - (float) $tagihan->total_dibayar);
        if ($nominal <= 0) {
            $nominal = (float) $tagihan->total_tagihan;
        }

        $enum = $this->metodeToEnum($metode);

        DB::transaction(function () use ($tagihan, $metode, $catatan, $nominal, $enum): void {
            // Pelunasan manual untuk intent pending bernominal sama menyelesaikan baris itu,
            // supaya tidak ada baris dobel dan jejak kanal asal tetap tersimpan.
            $intent = Pembayaran::query()
                ->where('tagihan_id', $tagihan->id)
                ->where('status', 'pending')
                ->where('nominal', $nominal)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($intent !== null) {
                $intent->forceFill([
                    'dibayar_at' => now(),
                    'verified_by' => auth()->id(),
                    'status' => 'berhasil',
                    'provider_payload' => array_filter([
                        ...(array) ($intent->provider_payload ?? []),
                        ...($catatan ? ['catatan' => $catatan] : []),
                    ]),
                ])->save();
            } else {
                Pembayaran::create([
                    'tagihan_id' => $tagihan->id,
                    'payment_gateway_id' => $this->gateways->idFor($enum),
                    'metode' => $enum,
                    'nominal' => $nominal,
                    'dibayar_at' => now(),
                    'verified_by' => auth()->id(),
                    'status' => 'berhasil',
                    'provider_payload' => $catatan ? ['catatan' => $catatan] : null,
                ]);
            }

            $tagihan->forceFill([
                'total_dibayar' => (float) $tagihan->total_dibayar + $nominal,
                'status' => 'lunas',
                'metode_bayar' => $metode,
                'paid_at' => now(),
            ])->save();
        });

        ActivityLog::create([
            'user_id' => auth()->id(),
            'aksi' => 'payment_recorded',
            'modul' => 'billing',
            'deskripsi' => 'Pembayaran '.$metode.' dicatat untuk '.$noInvoice,
            'metadata' => ['no_invoice' => $noInvoice, 'metode' => $metode, 'nominal' => $nominal],
        ]);

        return $this->find($noInvoice);
    }

    /**
     * Tandai invoice menunggu konfirmasi pembayaran.
     *
     * @return array<string, mixed>|null
     */
    public function markPending(string $noInvoice): ?array
    {
        $tagihan = $this->query()->where('no_invoice', $noInvoice)->first();
        if ($tagihan === null || in_array($tagihan->status, ['lunas', 'dibatalkan'], true)) {
            return null;
        }

        $tagihan->forceFill(['status' => 'sebagian'])->save();

        return $this->find($noInvoice);
    }

    /**
     * Batalkan / void invoice.
     *
     * @return array<string, mixed>|null
     */
    public function void(string $noInvoice, ?string $alasan = null): ?array
    {
        $tagihan = $this->query()->where('no_invoice', $noInvoice)->first();
        if ($tagihan === null || $tagihan->status === 'lunas') {
            return null;
        }

        $tagihan->forceFill([
            'status' => 'dibatalkan',
            'voided_at' => now(),
            'void_reason' => $alasan,
        ])->save();

        $this->documents->void($tagihan);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'aksi' => 'invoice_voided',
            'modul' => 'billing',
            'deskripsi' => 'Invoice '.$noInvoice.' dibatalkan'.($alasan ? ': '.$alasan : ''),
            'metadata' => ['no_invoice' => $noInvoice],
        ]);

        return $this->find($noInvoice);
    }

    /**
     * Catat pengingat WhatsApp yang dikirim.
     *
     * @return array<string, mixed>|null
     */
    public function markWaSent(string $noInvoice, string $template): ?array
    {
        $tagihan = $this->query()->where('no_invoice', $noInvoice)->first();

        if ($tagihan === null) {
            return null;
        }

        // Riwayat kirim per kanal (tabel pengingat_tagihan), bukan hanya audit.
        $this->documents->recordReminder(
            $tagihan,
            'whatsapp',
            (string) ($tagihan->pelanggan?->no_hp ?? ''),
            $template,
            'sent',
            'wa.me deep link dibuka operator',
        );

        ActivityLog::create([
            'user_id' => auth()->id(),
            'aksi' => 'wa_reminder',
            'modul' => 'billing',
            'deskripsi' => 'Pengingat WhatsApp ('.$template.') untuk '.$noInvoice,
            'metadata' => ['no_invoice' => $noInvoice, 'template' => $template],
        ]);

        return $this->find($noInvoice);
    }

    public function nextInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ym').'-';

        do {
            $last = DB::table('tagihan')->where('no_invoice', 'like', $prefix.'%')->max('no_invoice');
            $seq = $last === null ? 1 : ((int) substr((string) $last, -4)) + 1;
            $candidate = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        } while (DB::table('tagihan')->where('no_invoice', $candidate)->exists());

        return $candidate;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function customers(): Collection
    {
        return $this->activeCustomers()->map(fn ($pelanggan) => $this->customerRow($pelanggan));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function customerById(string $noCst): ?array
    {
        $pelanggan = Pelanggan::query()
            ->with($this->customerRelations())
            ->where('kode_pelanggan', $noCst)
            ->first();

        return $pelanggan === null ? null : $this->customerRow($pelanggan);
    }

    /**
     * @return Collection<int, string>
     */
    public function routers(): Collection
    {
        return DB::table('routers')->orderBy('nama_router')->pluck('nama_router')->values();
    }

    /**
     * Opsi target generate massal yang mencerminkan data DB: per mitra + Langsung.
     *
     * @return \Illuminate\Support\Collection<int, array{value: string, label: string}>
     */
    public function batchTargetOptions(): Collection
    {
        $options = collect();

        $mitraActive = \App\Models\Mitra::query()
            ->where('status', 'aktif')
            ->whereNull('deleted_at')
            ->orderBy('nama_mitra')
            ->get(['id', 'nama_mitra']);

        $hasLangsung = Pelanggan::query()->whereNull('mitra_id')->active()->exists();

        foreach ($mitraActive as $mitra) {
            $options->push(['value' => 'mitra:'.$mitra->id, 'label' => 'Mitra: '.$mitra->nama_mitra]);
        }

        if ($hasLangsung) {
            $options->push(['value' => 'langsung', 'label' => 'Langsung / Tanpa Mitra']);
        }

        return $options;
    }

    /**
     * @return Builder<Tagihan>
     */
    private function query()
    {
        return Tagihan::query()->with([
            'pelanggan.mitra',
            'langganan.paketInternet',
            'detail',
            'pembayaran' => fn ($q) => $q->where('status', 'berhasil'),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function customerRelations(): array
    {
        return ['langganan' => fn ($q) => $q->orderByRaw("case when status = 'aktif' then 0 else 1 end")->orderByDesc('id'), 'langganan.paketInternet'];
    }

    /**
     * @return Collection<int, Pelanggan>
     */
    private function activeCustomers(): Collection
    {
        $scopeIds = $this->scopePelangganIds();

        return Pelanggan::query()
            ->with($this->customerRelations())
            ->active()
            ->when($scopeIds !== null, fn ($q) => $q->whereIn('id', $scopeIds))
            ->orderBy('kode_pelanggan')
            ->get();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function batchTargets(string $periode, string $targetRouter, bool $prorata): Collection
    {
        $billed = DB::table('tagihan')->where('periode', $periode)->pluck('langganan_id')->all();
        [$year, $month] = array_map('intval', explode('-', $periode));
        $firstOfPeriod = now()->setDate($year, $month, 1)->startOfDay();
        $daysInMonth = $firstOfPeriod->daysInMonth;

        return Langganan::query()
            ->with(['pelanggan', 'paketInternet'])
            ->where('status', 'aktif')
            ->whereHas('pelanggan', fn ($q) => $q->active())
            ->orderBy('id')
            ->get()
            ->reject(fn (Langganan $langganan) => in_array($langganan->id, $billed, true))
            ->filter(fn (Langganan $langganan) => $this->matchesTarget($langganan->pelanggan, $targetRouter))
            ->map(function (Langganan $langganan) use ($prorata, $periode, $firstOfPeriod, $daysInMonth): ?array {
                $pelanggan = $langganan->pelanggan;

                $harga = (float) ($langganan->harga_snapshot ?: $langganan->paketInternet?->harga ?? 0);
                $prorataNote = null;

                if ($prorata && $langganan->tanggal_aktivasi !== null && $langganan->tanggal_aktivasi->gt($firstOfPeriod)) {
                    $daysLeft = $daysInMonth - $langganan->tanggal_aktivasi->day + 1;
                    $harga = (float) floor($daysLeft / $daysInMonth * $harga);
                    $prorataNote = "Prorata: {$daysLeft}/{$daysInMonth} hari";
                }

                $paket = $langganan->paketInternet?->nama_paket ?? '-';

                return [
                    'no_cst' => $pelanggan->kode_pelanggan,
                    'nama' => $pelanggan->nama_pelanggan,
                    'no_hp' => $pelanggan->no_hp,
                    'paket' => $paket,
                    'total' => $harga,
                    'prorata_note' => $prorataNote,
                    'deskripsi' => 'Langganan Internet '.$paket.' - '.now()->parse($periode.'-01')->translatedFormat('F Y'),
                    'pelanggan_id' => $pelanggan->id,
                    'langganan_id' => $langganan->id,
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * Cocokkan pelanggan dengan target generate: 'all', 'langsung' (tanpa mitra),
     * 'mitra:<id>', atau nama router/POP.
     */
    private function matchesTarget(?Pelanggan $pelanggan, string $target): bool
    {
        if ($target === 'all' || $target === '') {
            return true;
        }

        if ($pelanggan === null) {
            return false;
        }

        if ($target === 'langsung') {
            return $pelanggan->mitra_id === null;
        }

        if (str_starts_with($target, 'mitra:')) {
            return (int) $pelanggan->mitra_id === (int) substr($target, 6);
        }

        // Fallback lama: nama router/POP.
        $router = $this->routerFor((int) $pelanggan->id);

        return ($router->nama_router ?? null) === $target;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRow(Tagihan $tagihan): array
    {
        $pelanggan = $tagihan->pelanggan;
        $langganan = $tagihan->langganan;
        $router = $this->routerFor((int) ($pelanggan?->id ?? 0));
        $payments = $tagihan->pembayaran->sortBy('dibayar_at');
        $latest = $payments->last();

        $audit = [[
            'waktu' => $tagihan->created_at?->format('Y-m-d H:i') ?? '',
            'aksi' => 'created',
            'catatan' => 'Invoice diterbitkan',
        ]];

        foreach ($payments as $payment) {
            $audit[] = [
                'waktu' => $payment->dibayar_at?->format('Y-m-d H:i') ?? '',
                'aksi' => 'paid',
                'catatan' => 'Pembayaran dicatat ('.$this->methodLabel($payment->metode).')',
            ];
        }

        if ($tagihan->voided_at !== null) {
            $audit[] = [
                'waktu' => $tagihan->voided_at->format('Y-m-d H:i'),
                'aksi' => 'void',
                'catatan' => 'Invoice dibatalkan'.($tagihan->void_reason ? ': '.$tagihan->void_reason : ''),
            ];
        }

        foreach ($this->activityLogsFor($tagihan->no_invoice) as $log) {
            $audit[] = [
                'waktu' => $log->created_at?->format('Y-m-d H:i') ?? '',
                'aksi' => $log->aksi,
                'catatan' => (string) $log->deskripsi,
            ];
        }

        usort($audit, fn (array $a, array $b) => strcmp($a['waktu'], $b['waktu']));

        return [
            'no_invoice' => $tagihan->no_invoice,
            'no_cst' => $pelanggan?->kode_pelanggan ?? '-',
            'nama' => $pelanggan?->nama_pelanggan ?? '-',
            'mitra' => $pelanggan?->mitra?->nama_mitra,
            'kode_mitra' => $pelanggan?->mitra?->kode_mitra,
            'no_hp' => $pelanggan?->no_hp ?? '',
            'email' => $pelanggan?->email ?? null,
            'alamat_pasang' => $pelanggan?->alamat_pasang ?? null,
            'tipe' => $tagihan->tipe ?: 'bulanan',
            'paket' => $langganan?->paketInternet?->nama_paket ?? '-',
            'periode' => $tagihan->periode,
            'tanggal_terbit' => $tagihan->tanggal_tagihan?->toDateString() ?? '',
            'tanggal_jatuh_tempo' => $tagihan->jatuh_tempo?->toDateString() ?? '',
            'subtotal' => (float) $tagihan->subtotal,
            'diskon' => (float) $tagihan->diskon,
            'biaya_admin' => (float) $tagihan->biaya_admin,
            'ppn' => (float) $tagihan->ppn,
            'total' => (float) $tagihan->total_tagihan,
            'status' => self::STATUS_TO_EN[$tagihan->status] ?? $tagihan->status,
            'metode_pembayaran' => $tagihan->metode_bayar ?? ($latest ? $this->methodLabel($latest->metode) : null),
            'tanggal_bayar' => $tagihan->paid_at?->toDateString() ?? $latest?->dibayar_at?->toDateString(),
            'items' => $tagihan->detail
                ->map(fn ($detail) => [
                    'nama' => $detail->deskripsi,
                    'qty' => (int) $detail->qty,
                    'harga' => (float) $detail->harga_satuan,
                ])
                ->values()
                ->all(),
            'pppoe_username' => $langganan?->pppoe_username,
            'router' => $router->nama_router ?? null,
            'wilayah' => $router->lokasi ?? null,
            'odp' => $router->service_name ?? null,
            'audit_log' => $audit,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function customerRow(Pelanggan $pelanggan): array
    {
        $langganan = $pelanggan->langganan->first(fn (Langganan $l) => $l->status === 'aktif') ?? $pelanggan->langganan->first();
        $router = $this->routerFor((int) $pelanggan->id);

        return [
            'id' => $pelanggan->kode_pelanggan,
            'nama' => $pelanggan->nama_pelanggan,
            'no_hp' => $pelanggan->no_hp,
            'paket' => $langganan?->paketInternet?->nama_paket ?? '-',
            'tanggal_aktivasi' => $langganan?->tanggal_aktivasi?->toDateString(),
            'pppoe_username' => $langganan?->pppoe_username,
            'router' => $router->nama_router ?? null,
            'wilayah' => $router->lokasi ?? null,
            'odp' => $router->service_name ?? null,
            'status' => 'Aktif',
        ];
    }

    private function wilayahFor(int $pelangganId): string
    {
        $router = $this->routerFor($pelangganId);

        return $router->lokasi ?? $router->nama_router ?? '-';
    }

    private function routerFor(int $pelangganId): ?object
    {
        if ($this->routerMap === null) {
            $this->routerMap = DB::table('pelanggan_router as pr')
                ->join('routers as r', 'r.id', '=', 'pr.router_id')
                ->orderBy('pr.id')
                ->get(['pr.pelanggan_id', 'r.nama_router', 'r.lokasi', 'pr.service_name'])
                ->unique('pelanggan_id')
                ->keyBy('pelanggan_id');
        }

        return $this->routerMap->get($pelangganId);
    }

    /**
     * @return Collection<int, ActivityLog>
     */
    private function activityLogsFor(string $noInvoice): Collection
    {
        return ActivityLog::query()
            ->where('modul', 'billing')
            ->whereRaw("metadata->>'no_invoice' = ?", [$noInvoice])
            ->orderBy('created_at')
            ->limit(20)
            ->get();
    }

    private function metodeToEnum(string $metode): string
    {
        return match ($metode) {
            'midtrans' => 'qris',
            'cash', 'transfer' => 'transfer_manual',
            default => 'transfer_manual',
        };
    }

    private function methodLabel(?string $metode): string
    {
        return match ($metode) {
            'qris' => 'midtrans',
            'virtual_account' => 'transfer',
            'transfer_manual' => 'transfer',
            null => '-',
            default => $metode,
        };
    }
}
