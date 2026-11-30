<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\Pelanggan;
use App\Models\User;
use App\Support\DataTableResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Data Cabang / Area: daftar, tambah, edit, detail, status, admin cabang, dan
 * area coverage. Hak akses dijaga middleware `permission:cabang.view` /
 * `permission:cabang.manage` di routes/web.php.
 */
class CabangController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Cabang::query()->withCount(['pelanggan', 'mitra'])->with('admin');

        if (in_array($request->input('status'), ['aktif', 'nonaktif'], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($search = trim((string) $request->input('q'))) {
            $pattern = '%'.$search.'%';
            $query->where(function ($where) use ($pattern): void {
                $where->where('kode_cabang', 'ilike', $pattern)
                    ->orWhere('nama_cabang', 'ilike', $pattern)
                    ->orWhere('area_coverage', 'ilike', $pattern);
            });
        }

        if ($request->ajax()) {
            return DataTableResponse::from(
                $request,
                $query,
                fn ($filtered, string $search) => $filtered->where(function ($where) use ($search) {
                    $pattern = '%'.$search.'%';
                    $where->where('kode_cabang', 'ilike', $pattern)
                        ->orWhere('nama_cabang', 'ilike', $pattern)
                        ->orWhere('area_coverage', 'ilike', $pattern)
                        ->orWhereHas('admin', fn ($admin) => $admin->where('name', 'ilike', $pattern));
                }),
                [
                    'kode_cabang' => 'kode_cabang',
                    'nama_cabang' => 'nama_cabang',
                    'admin' => 'admin.name',
                    'status' => 'status',
                ],
                fn (Cabang $cabang) => [
                    'id' => $cabang->id,
                    'kode_cabang' => $cabang->kode_cabang,
                    'nama_cabang' => $cabang->nama_cabang,
                    'alamat' => $cabang->alamat,
                    'area_coverage' => $cabang->area_coverage,
                    'admin' => $cabang->admin?->name,
                    'mitra_count' => $cabang->mitra_count,
                    'pelanggan_count' => $cabang->pelanggan_count,
                    'status' => $cabang->status,
                    'show_url' => route('admin.cabang-area.show', $cabang->id),
                    'update_url' => route('admin.cabang-area.update', $cabang->id),
                    'status_url' => route('admin.cabang-area.status', $cabang->id),
                ],
                'cabang.created_at',
            );
        }

        return view('admin.cabang.index', [
            'rows' => $query->orderBy('kode_cabang')->paginate(15)->withQueryString(),
            'admins' => $this->adminOptions(),
            'summary' => [
                'total' => Cabang::count(),
                'active' => Cabang::where('status', 'aktif')->count(),
                'inactive' => Cabang::where('status', 'nonaktif')->count(),
                'customers' => Pelanggan::whereNotNull('cabang_id')->count(),
            ],
        ]);
    }

    /** Hapus beberapa cabang sekaligus dari checkbox tabel (soft delete). */
    public function bulkDelete(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $count = Cabang::whereIn('id', $data['ids'])->count();

        if ($count === 0) {
            return back()->withErrors(['ids' => 'Tidak ada cabang yang bisa dihapus.']);
        }

        Cabang::whereIn('id', $data['ids'])->delete();

        return back()->with('success', $count.' cabang berhasil dihapus.');
    }

    public function create(): View
    {
        return view('admin.cabang.create', ['admins' => $this->adminOptions()]);
    }

    /** Kode cabang berikutnya untuk pratinjau di modal tambah. */
    public function nextKode(): JsonResponse
    {
        return response()->json(['kode_cabang' => $this->nextKodeCabang()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Cabang::create($this->validated($request));

        return redirect()->route('admin.cabang-area.index')->with('success', 'Cabang berhasil ditambahkan.');
    }

    public function show(Cabang $cabang): View
    {
        $cabang->load(['admin', 'mitra' => fn ($query) => $query->orderBy('nama_mitra')]);

        return view('admin.cabang.show', [
            'cabang' => $cabang,
            'pelanggan' => $cabang->pelanggan()->with('mitra')->orderByDesc('id')->limit(10)->get(),
            'stats' => [
                'pelanggan_total' => $cabang->pelanggan()->count(),
                'pelanggan_active' => $cabang->pelanggan()->active()->count(),
                'mitra_total' => $cabang->mitra()->count(),
            ],
        ]);
    }

    public function edit(Cabang $cabang): View
    {
        return view('admin.cabang.edit', ['cabang' => $cabang, 'admins' => $this->adminOptions()]);
    }

    public function update(Request $request, Cabang $cabang): RedirectResponse
    {
        $cabang->update($this->validated($request, $cabang));

        return redirect()->route('admin.cabang-area.index')->with('success', 'Data cabang diperbarui.');
    }

    /** Ubah status cabang tanpa membuka form penuh. */
    public function updateStatus(Request $request, Cabang $cabang): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:aktif,nonaktif']]);

        $cabang->update(['status' => $data['status']]);

        return back()->with('success', 'Status cabang diperbarui.');
    }

    /** @return Collection<int, User> */
    private function adminOptions(): Collection
    {
        return User::query()
            ->whereHas('role', fn ($query) => $query->whereIn('name', ['admin', 'admin_kantor', 'super_admin']))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Cabang $cabang = null): array
    {
        $rules = [
            'kode_cabang' => [
                $cabang ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/',
                Rule::unique('cabang', 'kode_cabang')->ignore($cabang?->id),
            ],
            'nama_cabang' => ['required', 'string', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'area_coverage' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:aktif,nonaktif'],
            'admin_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ];

        $data = $request->validate($rules);

        if (! $cabang && empty($data['kode_cabang'])) {
            $data['kode_cabang'] = $this->nextKodeCabang();
        }

        return $data;
    }

    /** Kode cabang berikutnya: BR001, BR002, ... dari kode terakhir. */
    private function nextKodeCabang(): string
    {
        $last = Cabang::where('kode_cabang', 'like', 'BR%')
            ->orderByDesc('kode_cabang')
            ->value('kode_cabang');

        $next = ((int) preg_replace('/\D/', '', (string) $last)) + 1;

        return 'BR'.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
