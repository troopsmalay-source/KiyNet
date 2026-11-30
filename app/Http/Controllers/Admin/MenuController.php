<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Tagihan;
use App\Models\TaxSubmission;
use App\Support\DataTableResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Halaman sitemap yang membaca data modul lain (read-only). Menu:
 * Pajak, Laporan, Audit Log.
 */
class MenuController extends Controller
{
    public function pajak(Request $request): View|JsonResponse
    {
        $query = TaxSubmission::query()->with(['mitra', 'category']);

        if ($request->ajax()) {
            if (in_array($request->input('status'), ['draft', 'submitted', 'approved', 'rejected', 'changes_requested'], true)) {
                $query->where('status', $request->input('status'));
            }

            return DataTableResponse::from(
                $request,
                $query,
                fn ($filtered, string $search) => $filtered->where(function ($where) use ($search) {
                    $pattern = '%'.$search.'%';
                    $where->where('period', 'ilike', $pattern)
                        ->orWhereHas('mitra', fn ($m) => $m->where('nama_mitra', 'ilike', $pattern)->orWhere('kode_mitra', 'ilike', $pattern))
                        ->orWhereHas('category', fn ($c) => $c->where('name', 'ilike', $pattern));
                }),
                [
                    'mitra' => 'mitra_id',
                    'category' => 'tax_category_id',
                    'period' => 'period',
                    'gross_amount_idr' => 'gross_amount_idr',
                    'tax_amount_idr' => 'tax_amount_idr',
                    'status' => 'status',
                    'submitted_at' => 'submitted_at',
                ],
                fn (TaxSubmission $row) => [
                    'id' => $row->id,
                    'mitra' => $row->mitra?->nama_mitra ?? '-',
                    'kode_mitra' => $row->mitra?->kode_mitra ?? '',
                    'category' => $row->category?->name ?? '-',
                    'period' => $row->period,
                    'gross_amount_idr' => (int) $row->gross_amount_idr,
                    'tax_amount_idr' => (int) $row->tax_amount_idr,
                    'status' => $row->status,
                    'status_label' => [
                        'draft' => 'Draft',
                        'submitted' => 'Diajukan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'changes_requested' => 'Perlu revisi',
                    ][$row->status] ?? $row->status,
                    'submitted_at' => $row->submitted_at?->format('d M Y') ?? '-',
                ],
                'period',
            );
        }

        return view('admin.pajak.index', [
            'stats' => [
                'total' => (clone $query)->count(),
                'submitted' => (clone $query)->where('status', 'submitted')->count(),
                'approved' => (clone $query)->where('status', 'approved')->count(),
                'draft' => (clone $query)->where('status', 'draft')->count(),
                'tax_amount' => (int) (clone $query)->whereIn('status', ['submitted', 'approved'])->sum('tax_amount_idr'),
            ],
            'rekap' => $this->pajakRekap($request->input('periode')),
            'periode' => $request->input('periode') ?: now()->format('Y-m'),
            'periodes' => $this->pajakPeriodes(),
        ]);
    }

    /** Halaman cetak rekap pajak (print-friendly, simpan sebagai PDF via browser). */
    public function pajakRekapCetak(Request $request): View
    {
        $periode = $request->input('periode') ?: now()->format('Y-m');

        return view('admin.pajak.rekap-cetak', [
            'rekap' => $this->pajakRekap($periode),
            'periode' => $periode,
            'dicetak' => now(),
        ]);
    }

    /**
     * Rekapitulasi pajak bulanan sesuai kertas kerja DJP: pendapatan bruto
     * per sumber (langsung + per mitra), hak komisi mitra, dan setoran e-Billing.
     * Sumber angka: tagihan LUNAS pada periode terpilih.
     *
     * @return array<string, mixed>
     */
    private function pajakRekap(?string $periode): array
    {
        $periode = $periode ?: now()->format('Y-m');

        // Omzet bruto per sumber (mitra_id null = Langsung/mandiri) dari tagihan lunas.
        $rows = DB::table('tagihan')
            ->join('pelanggan', 'pelanggan.id', '=', 'tagihan.pelanggan_id')
            ->leftJoin('mitra', 'mitra.id', '=', 'pelanggan.mitra_id')
            ->where('tagihan.status', 'lunas')
            ->where('tagihan.periode', $periode)
            ->whereNull('pelanggan.deleted_at')
            ->selectRaw('pelanggan.mitra_id as mitra_id, mitra.nama_mitra as nama_mitra, mitra.komisi_persen as komisi_persen, count(*) as jumlah, coalesce(sum(tagihan.total_tagihan),0) as bruto')
            ->groupBy('pelanggan.mitra_id', 'mitra.nama_mitra', 'mitra.komisi_persen')
            ->orderByRaw('pelanggan.mitra_id nulls first')
            ->get();

        $sources = [];
        $totalBruto = 0.0;
        $totalKomisi = 0.0;
        $komisiBadan = 0.0;
        $komisiPerorangan = 0.0;

        foreach ($rows as $r) {
            $bruto = (float) $r->bruto;
            $komisi = round($bruto * ((float) ($r->komisi_persen ?? 0)) / 100, 2);
            $omzetBersih = $bruto - $komisi;

            $sources[] = [
                'label' => $r->mitra_id === null ? 'Pelanggan Mandiri (Tagihan Langsung)' : 'Pelanggan Mitra — '.$r->nama_mitra,
                'mitra_id' => $r->mitra_id,
                'jumlah' => (int) $r->jumlah,
                'bruto' => $bruto,
                'komisi' => $komisi,
                'omzet_bersih' => $omzetBersih,
            ];

            $totalBruto += $bruto;
            $totalKomisi += $komisi;
            if ($r->mitra_id !== null) {
                // Semua mitra diperlakukan sebagai badan untuk PPh 23 (dapat disesuaikan bila ada data OP).
                $komisiBadan += $komisi;
            }
        }

        // PPh Final UMKM 0,5% dari total omzet bruto.
        $pphFinal = round($totalBruto * 0.005, 2);
        // PPh 23 2% atas komisi mitra badan.
        $pph23 = round($komisiBadan * 0.02, 2);
        // PPh 21 atas komisi perorangan (bila ada).
        $pph21 = round($komisiPerorangan * 0.05, 2);
        // PPN 11% (PKP) — di sini disajikan estimasi; non-PKP dikosongkan di view.
        $ppn = round($totalBruto * 0.11, 2);

        return [
            'periode' => $periode,
            'sources' => $sources,
            'total' => [
                'jumlah' => array_sum(array_column($sources, 'jumlah')),
                'bruto' => $totalBruto,
                'komisi' => $totalKomisi,
                'omzet_bersih' => $totalBruto - $totalKomisi,
            ],
            'setoran' => [
                'pph_final' => $pphFinal,
                'pph23' => $pph23,
                'pph21' => $pph21,
                'ppn' => $ppn,
                'total' => $pphFinal + $pph23 + $pph21 + $ppn,
            ],
        ];
    }

    /** @return \Illuminate\Support\Collection<int, string> */
    private function pajakPeriodes()
    {
        return TaxSubmission::query()
            ->select('period')
            ->distinct()
            ->orderByDesc('period')
            ->pluck('period');
    }


    public function laporan(): View
    {
        return view('admin.laporan.index', [
            'periods' => Tagihan::query()
                ->selectRaw("periode, count(*) as jumlah, coalesce(sum(total_tagihan), 0) as terbit, coalesce(sum(total_tagihan - total_dibayar), 0) as sisa, coalesce(sum(total_dibayar), 0) as dibayar")
                ->groupBy('periode')
                ->orderByDesc('periode')
                ->get(),
            'byStatus' => Tagihan::query()
                ->selectRaw('status, count(*) as jumlah, coalesce(sum(total_tagihan), 0) as nilai')
                ->groupBy('status')
                ->get()
                ->keyBy('status'),
            // Grand total langsung dari tabel tagihan, untuk rekonsiliasi.
            'totals' => [
                'invoice' => (int) Tagihan::count(),
                'terbit' => (float) Tagihan::sum('total_tagihan'),
                'dibayar' => (float) Tagihan::sum('total_dibayar'),
                'piutang' => (float) Tagihan::query()->sum(DB::raw('total_tagihan - total_dibayar')),
            ],
        ]);
    }

    public function audit(Request $request): View
    {
        $query = ActivityLog::query()->with('user');

        if ($module = trim((string) $request->input('module'))) {
            $query->where('modul', $module);
        }

        if ($action = trim((string) $request->input('action'))) {
            $query->where('aksi', 'ilike', '%'.$action.'%');
        }

        return view('admin.audit.index', [
            'rows' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'modules' => ActivityLog::query()->select('modul')->distinct()->orderBy('modul')->pluck('modul'),
            'filters' => $request->only(['module', 'action']),
        ]);
    }
}
