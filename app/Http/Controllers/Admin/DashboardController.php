<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mitra;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Router;
use App\Models\Tagihan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const CHART_RANGES = ['7d', '30d', '3m', '12m'];

    public function index(Request $request): View
    {
        $scopeMitraId = $this->scopeMitraId();
        $mock = $this->mockData();
        $hasRecords = Pelanggan::exists() || Tagihan::exists() || Pembayaran::exists();

        return view('admin.dashboard', [
            'demoMode' => ! $hasRecords,
            'isMitraScope' => $scopeMitraId !== null,
            'scopeMitra' => $scopeMitraId !== null ? Mitra::find($scopeMitraId) : null,
            'customerStats' => $hasRecords ? $this->customerStats($scopeMitraId) : $mock['customerStats'],
            'partnerStats' => $this->partnerStats($mock['partnerStats'], $scopeMitraId),
            'billing' => $hasRecords ? $this->billingStats($scopeMitraId) : $mock['billing'],
            'revenue' => $hasRecords ? $this->revenueSeries($mock['revenue'], $scopeMitraId) : $mock['revenue'],
            'network' => $this->networkStats($mock['network'], $scopeMitraId),
            'routers' => $this->routerRows($mock['routers'], $scopeMitraId),
            'incidents' => $mock['incidents'],
            'today' => CarbonImmutable::today(),
        ]);
    }

    public function chart(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'range' => ['required', 'in:'.implode(',', self::CHART_RANGES)],
        ]);

        $scopeMitraId = $this->scopeMitraId();
        $demoMode = ! Pelanggan::exists() && ! Tagihan::exists() && ! Pembayaran::exists();

        return response()->json($this->buildChartData($validated['range'], $demoMode, $scopeMitraId));
    }

    /**
     * Scope mitra untuk dashboard: null berarti superadmin/admin (lihat semua),
     * berisi mitra_id bila pengguna adalah akun mitra.
     */
    private function scopeMitraId(): ?int
    {
        $user = auth()->user();

        if (! $user || $user->isCentral()) {
            return null;
        }

        return $user->hasRole('mitra') && $user->mitra_id !== null
            ? (int) $user->mitra_id
            : null;
    }

    private function scopePelangganQuery(?int $mitraId): Builder
    {
        return Pelanggan::query()->when(
            $mitraId !== null,
            fn (Builder $q) => $q->where('mitra_id', $mitraId),
        );
    }

    /**
     * Static sample data for widgets whose backend endpoints do not exist yet.
     *
     * TODO(api): replace every value sourced from here with its real endpoint.
     */
    private function mockData(): array
    {
        $path = resource_path('data/dashboard-mock.json');

        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    private function customerStats(?int $mitraId): array
    {
        return [
            'total' => $this->scopePelangganQuery($mitraId)->count(),
            'aktif' => $this->scopePelangganQuery($mitraId)->active()->count(),
            'isolir' => $this->scopePelangganQuery($mitraId)->isolated()->count(),
            'menunggak' => $this->scopePelangganQuery($mitraId)->whereIn(
                'id',
                Tagihan::query()
                    ->whereIn('status', ['belum_bayar', 'sebagian'])
                    ->select('pelanggan_id'),
            )->count(),
            'pending' => $this->scopePelangganQuery($mitraId)->awaitingInstallation()->count(),
            'churn' => $this->scopePelangganQuery($mitraId)->terminated()->count(),
        ];
    }

    private function partnerStats(array $mock, ?int $mitraId): array
    {
        // TODO(api): verifikasi dokumen, masa kontrak, dan tagihan bandwidth mitra
        // belum punya tabel/endpoint backend; nilai berikut masih data contoh.
        $aktif = $mitraId !== null
            ? Mitra::whereKey($mitraId)->where('status', 'aktif')->count()
            : Mitra::where('status', 'aktif')->count();

        return [
            'aktif' => $aktif,
            'menungguVerifikasi' => $mock['menungguVerifikasi'],
            'kontrakSegeraBerakhir' => $mock['kontrakSegeraBerakhir'],
            'tagihanBandwidthTertunggak' => $mock['tagihanBandwidthTertunggak'],
            'tagihanBandwidthNominal' => $mock['tagihanBandwidthNominal'],
        ];
    }

    private function billingStats(?int $mitraId): array
    {
        $unpaid = ['belum_bayar', 'sebagian'];

        $query = Tagihan::query()->when(
            $mitraId !== null,
            fn (Builder $q) => $q->whereHas('pelanggan', fn (Builder $p) => $p->where('mitra_id', $mitraId)),
        );

        return [
            'invoiceTerbit' => (clone $query)->whereIn('status', ['belum_bayar', 'sebagian', 'lunas'])->count(),
            'lunas' => (clone $query)->where('status', 'lunas')->count(),
            'belumLunas' => (clone $query)->whereIn('status', $unpaid)->count(),
            'jatuhTempoHariIni' => (clone $query)->whereIn('status', $unpaid)
                ->whereDate('jatuh_tempo', CarbonImmutable::today()->toDateString())
                ->count(),
            'piutangAktif' => (float) (clone $query)->whereIn('status', $unpaid)
                ->selectRaw('COALESCE(SUM(total_tagihan - total_dibayar), 0) AS total')
                ->value('total'),
        ];
    }

    /**
     * Build the revenue comparison series from real payments plus sample wholesale data.
     *
     * TODO(api): wholesale/bandwidth revenue needs its own ledger endpoint.
     */
    private function revenueSeries(array $mock, ?int $mitraId): array
    {
        $today = CarbonImmutable::today();
        $monthlyLabels = [];
        $retail = [];

        $pembayaranScope = fn () => Pembayaran::query()
            ->where('status', 'berhasil')
            ->whereHas('tagihan.pelanggan', fn (Builder $p) => $p->when($mitraId !== null, fn (Builder $q) => $q->where('mitra_id', $mitraId)));

        for ($offset = 11; $offset >= 0; $offset--) {
            $month = $today->startOfMonth()->subMonths($offset);
            $monthlyLabels[] = $month->locale('id')->isoFormat('MMM YY');
            $retail[] = (int) $pembayaranScope()
                ->whereBetween('dibayar_at', [$month->startOfMonth(), $month->endOfMonth()])
                ->sum('nominal');
        }

        $wholesaleSource = $mock['monthly']['wholesale'];
        $wholesale = [];
        foreach (array_keys($monthlyLabels) as $index) {
            $wholesale[] = $mitraId !== null ? 0 : (int) ($wholesaleSource[$index % count($wholesaleSource)] ?? 0);
        }

        $dailyLabels = [];
        $dailyRetail = [];
        foreach (range(1, $today->day) as $day) {
            $date = $today->startOfMonth()->addDays($day - 1);
            $dailyLabels[] = $date->locale('id')->isoFormat('D MMM');
            $dailyRetail[] = (int) $pembayaranScope()
                ->whereDate('dibayar_at', $date->toDateString())
                ->sum('nominal');
        }

        return [
            'monthly' => [
                'labels' => $monthlyLabels,
                'retail' => $retail,
                'wholesale' => $wholesale,
            ],
            'daily' => [
                'labels' => $dailyLabels,
                'retail' => $dailyRetail,
                'wholesale' => array_slice(
                    $mitraId !== null ? array_fill(0, count($dailyLabels), 0) : $mock['daily']['wholesale'],
                    0,
                    count($dailyLabels),
                ),
            ],
        ];
    }

    private function networkStats(array $mock, ?int $mitraId): array
    {
        // TODO(api): CPU load dan latency harus diambil dari endpoint health-check MikroTik.
        return [
            'totalRouter' => $mitraId !== null ? 0 : max(Router::count(), $mock['totalRouter']),
            'online' => $mitraId !== null ? 0 : $mock['online'],
            'offline' => $mitraId !== null ? 0 : $mock['offline'],
            'avgCpuLoad' => $mitraId !== null ? 0 : $mock['avgCpuLoad'],
            'avgLatencyMs' => $mitraId !== null ? 0 : $mock['avgLatencyMs'],
        ];
    }

    private function routerRows(array $mockRouters, ?int $mitraId): array
    {
        if ($mitraId !== null) {
            return [];
        }

        $routers = Router::query()->orderBy('nama_router')->get();

        if ($routers->isEmpty()) {
            // TODO(api): ganti dengan respons MikroTik API per router.
            return $mockRouters;
        }

        return $routers->map(fn (Router $router) => [
            'name' => $router->nama_router,
            'ip' => $router->ip_address,
            'routeros' => '—',
            'uptime' => '—',
            'status' => $router->status === 'aktif' ? 'unknown' : 'offline',
            'cpu' => null,
            'latency' => null,
            'api' => 'unknown',
            'ssh' => 'unknown',
            'location' => $router->lokasi,
        ])->all();
    }

    private function buildChartData(string $range, bool $demoMode = false, ?int $mitraId = null): array
    {
        $today = CarbonImmutable::today();
        $monthly = in_array($range, ['3m', '12m'], true);

        if ($monthly) {
            $periodCount = $range === '3m' ? 3 : 12;
            $firstPeriod = $today->startOfMonth()->subMonths($periodCount - 1);
            $start = $firstPeriod;
            $end = $today->endOfDay();
            $periods = collect(range(0, $periodCount - 1))
                ->map(fn (int $offset) => $firstPeriod->addMonths($offset));
            $groupExpression = "TO_CHAR(DATE_TRUNC('month', %s), 'YYYY-MM')";
        } else {
            $periodCount = $range === '7d' ? 7 : 30;
            $start = $today->subDays($periodCount - 1)->startOfDay();
            $end = $today->endOfDay();
            $periods = collect(range(0, $periodCount - 1))
                ->map(fn (int $offset) => $start->addDays($offset));
            $groupExpression = "TO_CHAR(DATE_TRUNC('day', %s), 'YYYY-MM-DD')";
        }

        $keyFor = fn (CarbonImmutable $date): string => $monthly
            ? $date->format('Y-m')
            : $date->format('Y-m-d');
        $labels = $periods->map(fn (CarbonImmutable $date) => $date->locale('id')->isoFormat($monthly ? 'MMM YY' : 'D MMM'))->all();
        $keys = $periods->map($keyFor);

        if ($demoMode) {
            $demoShape = $monthly
                ? [0.62, 0.78, 0.7, 0.88, 0.76, 0.94, 0.82, 1, 0.91, 1.08, 0.97, 1.15]
                : [0.2, 0.3, 0.18, 0.45, 0.34, 0.58, 0.42, 0.68, 0.55, 0.8, 0.62, 0.9, 0.72, 1];
            $shape = collect(range(0, $periodCount - 1))
                ->map(fn (int $index): float => $demoShape[$index % count($demoShape)])
                ->all();
            $invoices = array_map(fn (float $weight) => round(950000 * $weight), $shape);
            $payments = array_map(fn (float $weight) => round(720000 * $weight), $shape);
            $newCustomers = array_map(fn (float $weight) => (int) round(5 * $weight), $shape);
            $activeCustomers = array_map(fn (int $new) => $new * 4, $newCustomers);
            $isolatedCustomers = array_map(fn (int $new) => $new, $newCustomers);

            return [
                'labels' => $labels,
                'tagihan' => $invoices,
                'pembayaran' => $payments,
                'pelangganBaru' => $newCustomers,
                'pelangganAktif' => $activeCustomers,
                'pelangganTerisolir' => $isolatedCustomers,
                'demo' => true,
            ];
        }

        $invoiceExpression = sprintf($groupExpression, 'tanggal_tagihan');
        $invoices = Tagihan::query()
            ->whereHas('pelanggan', fn (Builder $p) => $p->when($mitraId !== null, fn (Builder $q) => $q->where('mitra_id', $mitraId)))
            ->whereBetween('tanggal_tagihan', [$start->toDateString(), $end->toDateString()])
            ->selectRaw($invoiceExpression.' AS period, SUM(total_tagihan) AS total')
            ->groupByRaw($invoiceExpression)
            ->pluck('total', 'period');

        $paymentExpression = sprintf($groupExpression, 'dibayar_at');
        $payments = Pembayaran::query()
            ->where('status', 'berhasil')
            ->whereHas('tagihan.pelanggan', fn (Builder $p) => $p->when($mitraId !== null, fn (Builder $q) => $q->where('mitra_id', $mitraId)))
            ->whereBetween('dibayar_at', [$start, $end])
            ->selectRaw($paymentExpression.' AS period, SUM(nominal) AS total')
            ->groupByRaw($paymentExpression)
            ->pluck('total', 'period');

        $customerExpression = sprintf($groupExpression, 'created_at');
        $customerRows = Pelanggan::query()
            ->whereHas('langganan', fn (Builder $l) => $l->when($mitraId !== null, fn (Builder $q) => $q->whereHas('pelanggan', fn (Builder $p) => $p->where('mitra_id', $mitraId))))
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw($customerExpression.' AS period, status, COUNT(*) AS total')
            ->groupByRaw($customerExpression.', status')
            ->get();
        $customersByPeriod = $customerRows->groupBy('period');

        return [
            'labels' => $labels,
            'tagihan' => $keys->map(fn (string $key) => (float) $invoices->get($key, 0))->values()->all(),
            'pembayaran' => $keys->map(fn (string $key) => (float) $payments->get($key, 0))->values()->all(),
            'pelangganBaru' => $keys->map(fn (string $key) => (int) $customersByPeriod->get($key, collect())->sum('total'))->values()->all(),
            'pelangganAktif' => $keys->map(fn (string $key) => (int) $customersByPeriod->get($key, collect())->whereIn('status', Pelanggan::statusVariants(...Pelanggan::GROUP_ACTIVE))->sum('total'))->values()->all(),
            'pelangganTerisolir' => $keys->map(fn (string $key) => (int) $customersByPeriod->get($key, collect())->whereIn('status', Pelanggan::statusVariants(...Pelanggan::GROUP_ISOLATED))->sum('total'))->values()->all(),
            'demo' => false,
        ];
    }
}
