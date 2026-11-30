<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\Mitra;
use App\Models\PaketInternet;
use App\Models\Pelanggan;
use App\Models\PengingatTagihan;
use App\Models\Tagihan;
use App\Support\DataTableResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PelangganController extends Controller
{
    /** Kolom CSV yang diterima saat import (urutan bebas, pakai header). */
    private const IMPORT_COLUMNS = [
        'kode_pelanggan', 'nama_pelanggan', 'no_hp', 'whatsapp', 'email',
        'alamat_pasang', 'status', 'cabang_kode', 'mitra_kode', 'mac_address',
    ];

    public function index(Request $request): View|JsonResponse
    {
        $query = $this->baseQuery($request);

        if ($request->ajax()) {
            return DataTableResponse::from(
                $request,
                $query,
                fn ($filtered, string $search) => $this->applySearch($filtered, $search),
                [
                    'kode_pelanggan' => 'pelanggan.kode_pelanggan',
                    'nama_pelanggan' => 'pelanggan.nama_pelanggan',
                    'no_hp' => 'pelanggan.no_hp',
                    'mitra' => 'mitra.nama_mitra',
                    'status' => 'pelanggan.status',
                ],
                fn (Pelanggan $pelanggan) => [
                    'id' => $pelanggan->id,
                    'kode_pelanggan' => $pelanggan->kode_pelanggan,
                    'nama_pelanggan' => $pelanggan->nama_pelanggan,
                    'no_hp' => $pelanggan->no_hp,
                    'email' => $pelanggan->email,
                    'alamat_pasang' => $pelanggan->alamat_pasang,
                    'mitra' => $pelanggan->nama_mitra,
                    'mitra_id' => $pelanggan->mitra_id,
                    'status' => $pelanggan->status,
                    'show_url' => route('admin.pelanggan.show', $pelanggan->id),
                    'edit_url' => route('admin.pelanggan.edit', $pelanggan->id),
                    'update_url' => route('admin.pelanggan.update', $pelanggan->id),
                ],
                'pelanggan.created_at',
            );
        }

        return view('admin.pelanggan.index', [
            'ringkasan' => $this->summary($request),
            'statusList' => Pelanggan::STATUS,
            'mitra' => Mitra::orderBy('nama_mitra')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.pelanggan.create', ['mitra' => Mitra::orderBy('nama_mitra')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mitra_id' => 'nullable|exists:mitra,id',
            'nama_pelanggan' => 'required|string|max:150',
            'no_hp' => 'required|string|max:25',
            'email' => 'nullable|email|max:255',
            'alamat_pasang' => 'required|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'nik' => 'nullable|string|max:30',
            'catatan' => 'nullable|string',
        ]);

        if ($this->isMitraUser()) {
            $data['mitra_id'] = auth()->user()->mitra_id;
        }

        $data['kode_pelanggan'] = 'KN-'.now()->format('ym').'-'.Str::upper(Str::random(6));
        $data['status'] = 'lead';

        Pelanggan::create($data);

        return redirect()->route('admin.pelanggan.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function show(Pelanggan $pelanggan): View
    {
        $this->authorizeMitra($pelanggan);

        return view('admin.pelanggan.show', compact('pelanggan'));
    }

    public function edit(Pelanggan $pelanggan): View
    {
        $this->authorizeMitra($pelanggan);

        return view('admin.pelanggan.edit', [
            'pelanggan' => $pelanggan,
            'mitra' => Mitra::orderBy('nama_mitra')->get(),
        ]);
    }

    public function update(Request $request, Pelanggan $pelanggan): RedirectResponse
    {
        $this->authorizeMitra($pelanggan);

        $data = $request->validate([
            'mitra_id' => 'nullable|exists:mitra,id',
            'nama_pelanggan' => 'required|string|max:150',
            'no_hp' => 'required|string|max:25',
            'email' => 'nullable|email|max:255',
            'alamat_pasang' => 'required|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'nik' => 'nullable|string|max:30',
            'status' => 'required|in:'.implode(',', Pelanggan::STATUS),
            'catatan' => 'nullable|string',
        ]);

        if ($this->isMitraUser()) {
            $data['mitra_id'] = auth()->user()->mitra_id;
        }

        $pelanggan->update($data);

        return redirect()->route('admin.pelanggan.index')->with('success', 'Data pelanggan diperbarui.');
    }

    public function destroy(Pelanggan $pelanggan): RedirectResponse
    {
        $this->authorizeMitra($pelanggan);
        $pelanggan->delete();

        return back()->with('success', 'Pelanggan dinonaktifkan dari daftar (soft delete).');
    }

    /** Hapus beberapa pelanggan sekaligus dari checkbox tabel. */
    public function bulkDelete(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $query = Pelanggan::query()->whereIn('id', $data['ids']);

        if ($this->isMitraUser()) {
            $query->where('mitra_id', auth()->user()->mitra_id);
        }

        $count = $query->count();

        if ($count === 0) {
            return back()->withErrors(['ids' => 'Tidak ada pelanggan yang bisa dihapus.']);
        }

        $query->delete();

        return back()->with('success', $count.' pelanggan berhasil dihapus.');
    }

    /** Export CSV sesuai filter yang sedang aktif. */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->baseQuery($request);

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['kode_pelanggan', 'nama_pelanggan', 'no_hp', 'whatsapp', 'email', 'alamat_pasang', 'status', 'cabang', 'mitra', 'paket', 'ip_address', 'mac_address', 'tanggal_pemasangan']);

            (clone $query)->orderBy('pelanggan.id')->chunk(500, function ($rows) use ($out): void {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->kode_pelanggan,
                        $row->nama_pelanggan,
                        $row->no_hp,
                        $row->whatsapp,
                        $row->email,
                        $row->alamat_pasang,
                        $row->status,
                        $row->nama_cabang,
                        $row->nama_mitra,
                        $row->nama_paket,
                        $row->ip_static ?: $row->remote_address,
                        $row->mac_address,
                        $row->tanggal_pemasangan,
                    ]);
                }
            });

            fclose($out);
        }, 'pelanggan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Import CSV: update berdasarkan kode_pelanggan, atau buat baru bila kosong. */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $file = $request->file('file');
        $parsed = $this->parseCsv($file);

        if ($parsed['rows'] === []) {
            return back()->withErrors(['file' => 'File CSV kosong atau header tidak dikenali. Kolom wajib: '.implode(', ', self::IMPORT_COLUMNS)]);
        }

        $created = 0;
        $updated = 0;
        $errors = [];
        $mitraScope = $this->isMitraUser() ? auth()->user()->mitra_id : null;

        foreach ($parsed['rows'] as $index => $row) {
            $payload = $this->mapImportRow($row, $mitraScope);

            $validator = Validator::make($payload, [
                'nama_pelanggan' => ['required', 'string', 'max:150'],
                'no_hp' => ['required', 'string', 'max:25'],
                'email' => ['nullable', 'email', 'max:255'],
                'alamat_pasang' => ['nullable', 'string'],
                'status' => ['nullable', 'in:'.implode(',', Pelanggan::STATUS)],
                'mac_address' => ['nullable', 'string', 'max:30'],
            ]);

            if ($validator->fails()) {
                if (count($errors) < 5) {
                    $errors[] = 'Baris '.$index.': '.implode(' ', $validator->errors()->all());
                }

                continue;
            }

            $data = $validator->validated();
            $data['status'] = $data['status'] ?? 'lead';
            $data['alamat_pasang'] = $data['alamat_pasang'] ?? '-';
            $data['no_hp'] = $payload['no_hp'];

            if ($payload['kode_pelanggan'] !== null) {
                $existing = Pelanggan::where('kode_pelanggan', $payload['kode_pelanggan'])->first();

                if ($existing) {
                    if ($mitraScope !== null && (int) $existing->mitra_id !== (int) $mitraScope) {
                        continue;
                    }

                    $existing->update($data);
                    $updated++;

                    continue;
                }
            }

            $data['kode_pelanggan'] = $payload['kode_pelanggan'] ?? 'KN-'.now()->format('ym').'-'.Str::upper(Str::random(6));
            $data['mitra_id'] = $payload['mitra_id'] ?? $mitraScope;
            $data['whatsapp'] = $payload['whatsapp'] ?? $data['no_hp'];
            $data['cabang_id'] = $payload['cabang_id'];
            Pelanggan::create($data);
            $created++;
        }

        $message = "Import selesai: {$created} pelanggan baru, {$updated} diperbarui.";

        if ($errors !== []) {
            return back()->with('success', $message)->withErrors(['file' => $errors]);
        }

        return back()->with('success', $message);
    }

    /** Bulk update status / reminder untuk pelanggan terpilih. */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:activate,isolate,suspend,terminate,remind'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $query = Pelanggan::query()->whereIn('id', $data['ids']);

        if ($this->isMitraUser()) {
            $query->where('mitra_id', auth()->user()->mitra_id);
        }

        $customers = $query->get();

        if ($customers->isEmpty()) {
            return back()->withErrors(['ids' => 'Tidak ada pelanggan yang bisa diproses.']);
        }

        $status = match ($data['action']) {
            'activate' => 'active',
            'isolate' => 'isolated',
            'suspend' => 'suspend',
            'terminate' => 'terminated',
            default => null,
        };

        if ($status !== null) {
            Pelanggan::whereIn('id', $customers->pluck('id'))->update(['status' => $status]);

            return back()->with('success', $customers->count().' pelanggan diperbarui menjadi status '.$status.'.');
        }

        // remind: catat pengingat untuk setiap tagihan belum lunas pelanggan terpilih.
        $reminders = 0;

        Tagihan::query()
            ->whereIn('pelanggan_id', $customers->pluck('id'))
            ->whereIn('status', ['belum_bayar', 'sebagian'])
            ->with('pelanggan')
            ->chunkById(200, function ($tagihan) use (&$reminders): void {
                foreach ($tagihan as $row) {
                    PengingatTagihan::create([
                        'tagihan_id' => $row->id,
                        'kanal' => 'whatsapp',
                        'tujuan' => $row->pelanggan?->whatsapp ?: $row->pelanggan?->no_hp ?: '-',
                        'jenis_pengingat' => 'manual_bulk',
                        'status' => 'queued',
                    ]);
                    $reminders++;
                }
            });

        return back()->with('success', $reminders.' pengingat dijadwalkan untuk '.$customers->count().' pelanggan.');
    }

    private function baseQuery(Request $request): Builder
    {
        $query = Pelanggan::query()
            ->leftJoin('mitra', 'mitra.id', '=', 'pelanggan.mitra_id')
            ->leftJoin('cabang', 'cabang.id', '=', 'pelanggan.cabang_id')
            ->select('pelanggan.*')
            ->addSelect([
                'nama_mitra' => Mitra::select('nama_mitra')->whereColumn('mitra.id', 'pelanggan.mitra_id')->limit(1),
                'nama_cabang' => Cabang::select('nama_cabang')->whereColumn('cabang.id', 'pelanggan.cabang_id')->limit(1),
                'nama_paket' => DB::table('paket_internet')
                    ->join('langganan', 'langganan.paket_internet_id', '=', 'paket_internet.id')
                    ->whereColumn('langganan.pelanggan_id', 'pelanggan.id')
                    ->orderByDesc('langganan.id')
                    ->select('paket_internet.nama_paket')
                    ->limit(1),
                'ip_static' => DB::table('langganan')
                    ->whereColumn('langganan.pelanggan_id', 'pelanggan.id')
                    ->whereNotNull('langganan.ip_static')
                    ->orderByDesc('langganan.id')
                    ->select('langganan.ip_static')
                    ->limit(1),
                'remote_address' => DB::table('pelanggan_router')
                    ->whereColumn('pelanggan_router.pelanggan_id', 'pelanggan.id')
                    ->orderByDesc('pelanggan_router.id')
                    ->select('pelanggan_router.remote_address')
                    ->limit(1),
            ]);

        if ($this->isMitraUser()) {
            $query->where('pelanggan.mitra_id', auth()->user()->mitra_id);
        }

        if (($cabangId = (int) $request->input('cabang_id')) > 0) {
            $query->where('pelanggan.cabang_id', $cabangId);
        }

        if (($mitraFilter = $request->input('mitra_id')) === 'langsung') {
            // "Langsung" di tabel = nama mitra kosong: mitra_id NULL atau
            // mitranya sudah dihapus (soft delete), sama seperti tampilan kolom.
            if (! $this->isMitraUser()) {
                $query->where(function ($where): void {
                    $where->whereNull('pelanggan.mitra_id')
                        ->orWhereNotExists(function ($mitra) {
                            $mitra->select(DB::raw(1))
                                ->from('mitra')
                                ->whereColumn('mitra.id', 'pelanggan.mitra_id')
                                ->whereNull('mitra.deleted_at');
                        });
                });
            }
        } elseif (($mitraId = (int) $mitraFilter) > 0 && ! $this->isMitraUser()) {
            $query->where('pelanggan.mitra_id', $mitraId);
        }

        if (($paketId = (int) $request->input('paket_id')) > 0) {
            $query->whereHas('langganan', fn ($sub) => $sub->where('paket_internet_id', $paketId));
        }

        if (in_array($request->input('status'), Pelanggan::STATUS, true)) {
            $query->whereStatus((string) $request->input('status'));
        }

        if ($from = $request->input('tanggal_dari')) {
            $query->whereDate('pelanggan.created_at', '>=', $from);
        }

        if ($to = $request->input('tanggal_sampai')) {
            $query->whereDate('pelanggan.created_at', '<=', $to);
        }

        if ($search = trim((string) $request->input('q'))) {
            $this->applySearch($query, mb_substr($search, 0, 100));
        }

        return $query;
    }

    private function applySearch(Builder $query, string $search): void
    {
        $pattern = '%'.$search.'%';

        $query->where(function ($where) use ($pattern): void {
            $where->where('pelanggan.nama_pelanggan', 'ilike', $pattern)
                ->orWhere('pelanggan.kode_pelanggan', 'ilike', $pattern)
                ->orWhere('pelanggan.no_hp', 'ilike', $pattern)
                ->orWhere('pelanggan.whatsapp', 'ilike', $pattern)
                ->orWhere('pelanggan.username', 'ilike', $pattern)
                ->orWhere('pelanggan.mac_address', 'ilike', $pattern)
                ->orWhere('mitra.nama_mitra', 'ilike', $pattern)
                ->orWhereExists(fn ($sub) => $sub->select(DB::raw(1))
                    ->from('langganan')
                    ->whereColumn('langganan.pelanggan_id', 'pelanggan.id')
                    ->where('langganan.ip_static', 'ilike', $pattern))
                ->orWhereExists(fn ($sub) => $sub->select(DB::raw(1))
                    ->from('pelanggan_router')
                    ->whereColumn('pelanggan_router.pelanggan_id', 'pelanggan.id')
                    ->where('pelanggan_router.remote_address', 'ilike', $pattern));
        });
    }

    /** @return array{total:int, aktif:int, terisolir:int, lead:int} */
    private function summary(Request $request): array
    {
        $base = fn (): Builder => $this->baseQuery($request);

        return [
            'total' => $base()->count(),
            'aktif' => $base()->active()->count(),
            'terisolir' => $base()->isolated()->count(),
            'lead' => $base()->awaitingInstallation()->count(),
        ];
    }

    /** @return \Illuminate\Support\Collection<int, object> */
    private function mitraOptions()
    {
        $query = Mitra::query()->orderBy('nama_mitra')->get(['id', 'nama_mitra']);

        return $this->isMitraUser()
            ? $query->where('id', auth()->user()->mitra_id)->values()
            : $query;
    }

    /**
     * @return array{header: list<string>, rows: list<array<string, string|null>>}
     */
    private function parseCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return ['header' => [], 'rows' => []];
        }

        $header = [];
        $rows = [];

        while (($line = fgetcsv($handle)) !== false) {
            $line = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $line);

            if ($header === []) {
                $header = array_map(fn ($value) => Str::snake(Str::lower((string) $value)), $line);

                continue;
            }

            if (array_filter($line, fn ($value) => $value !== null && $value !== '') === []) {
                continue;
            }

            $row = [];

            foreach ($header as $position => $column) {
                if (in_array($column, self::IMPORT_COLUMNS, true)) {
                    $row[$column] = $line[$position] ?? null;
                }
            }

            if ($row !== []) {
                $rows[] = $row;
            }
        }

        fclose($handle);

        return ['header' => $header, 'rows' => $rows];
    }

    /**
     * @param  array<string, string|null>  $row
     * @return array<string, mixed>
     */
    private function mapImportRow(array $row, ?int $mitraScope): array
    {
        $cabangId = null;

        if (! empty($row['cabang_kode'])) {
            $cabangId = Cabang::where('kode_cabang', $row['cabang_kode'])->value('id');
        }

        $mitraId = $mitraScope;

        if ($mitraId === null && ! empty($row['mitra_kode'])) {
            $mitraId = Mitra::where('kode_mitra', $row['mitra_kode'])->value('id');
        }

        return [
            'kode_pelanggan' => $row['kode_pelanggan'] ?? null,
            'nama_pelanggan' => $row['nama_pelanggan'] ?? null,
            'no_hp' => $row['no_hp'] ?? null,
            'whatsapp' => $row['whatsapp'] ?? null,
            'email' => $row['email'] ?? null,
            'alamat_pasang' => $row['alamat_pasang'] ?? null,
            'status' => Pelanggan::normalizeStatus($row['status'] ?? null),
            'mac_address' => $row['mac_address'] ?? null,
            'cabang_id' => $cabangId,
            'mitra_id' => $mitraId,
        ];
    }

    private function isMitraUser(): bool
    {
        return auth()->user()?->hasRole('mitra') === true;
    }

    private function authorizeMitra(Pelanggan $pelanggan): void
    {
        if ($this->isMitraUser()) {
            abort_unless((int) $pelanggan->mitra_id === (int) auth()->user()->mitra_id, 403);
        }
    }
}
