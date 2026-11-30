<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cabang;
use App\Models\Mitra;
use App\Models\PartnerBandwidthContract;
use App\Models\Pelanggan;
use App\Models\Role;
use App\Models\User;
use App\Support\DataTableResponse;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MitraController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = $this->scopedQuery()->withCount('pelanggan');

        if ($request->ajax()) {
            if (in_array($request->input('status'), ['pending', 'aktif', 'suspended', 'nonaktif'], true)) {
                $query->where('status', $request->input('status'));
            }

            return DataTableResponse::from(
                $request,
                $query,
                fn ($filtered, string $search) => $filtered->where(function ($where) use ($search) {
                    $pattern = '%'.$search.'%';
                    $where->where('kode_mitra', 'ilike', $pattern)
                        ->orWhere('nama_mitra', 'ilike', $pattern)
                        ->orWhere('nama_pic', 'ilike', $pattern)
                        ->orWhere('no_hp', 'ilike', $pattern)
                        ->orWhere('email', 'ilike', $pattern);
                }),
                [
                    'kode_mitra' => 'kode_mitra',
                    'nama_mitra' => 'nama_mitra',
                    'nama_pic' => 'nama_pic',
                    'no_hp' => 'no_hp',
                    'email' => 'email',
                    'pelanggan_count' => 'pelanggan_count',
                    'status' => 'status',
                ],
                fn (Mitra $mitra) => [
                    'id' => $mitra->id,
                    'kode_mitra' => $mitra->kode_mitra,
                    'nama_mitra' => $mitra->nama_mitra,
                    'nama_pic' => $mitra->nama_pic,
                    'no_hp' => $mitra->no_hp,
                    'email' => $mitra->email,
                    'pelanggan_count' => $mitra->pelanggan_count,
                    'status' => $mitra->status,
                    'alamat' => $mitra->alamat,
                    'show_url' => route('admin.mitra.show', $mitra->id),
                    'edit_url' => route('admin.mitra.edit', $mitra->id),
                    'update_url' => route('admin.mitra.update', $mitra->id),
                ],
            );
        }

        return view('admin.mitra.index', [
            'summary' => [
                'total' => (clone $query)->count(),
                'active' => (clone $query)->where('status', 'aktif')->count(),
                'inactive' => (clone $query)->where('status', 'nonaktif')->count(),
                'pending' => (clone $query)->where('status', 'pending')->count(),
                'suspended' => (clone $query)->where('status', 'suspended')->count(),
                'customers' => TenantContext::isCentral(auth()->user())
                    ? Pelanggan::whereNotNull('mitra_id')->count()
                    : Pelanggan::where('mitra_id', auth()->user()?->mitra_id)->count(),
            ],
        ]);
    }

    /** Hapus beberapa mitra sekaligus dari checkbox tabel (soft delete). */
    public function bulkDelete(Request $request): RedirectResponse
    {
        $this->ensureCanManage();

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $count = Mitra::whereIn('id', $data['ids'])->count();

        if ($count === 0) {
            return back()->withErrors(['ids' => 'Tidak ada mitra yang bisa dihapus.']);
        }

        Mitra::whereIn('id', $data['ids'])->delete();

        return back()->with('success', $count.' mitra berhasil dihapus.');
    }

    public function create(): View
    {
        $this->ensureCanManage();

        return view('admin.mitra.create', [
            'cabang' => Cabang::orderBy('nama_cabang')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManage();

        $data = $this->validated($request);
        $data['kode_mitra'] = 'MT-'.Str::upper(Str::random(8));

        Mitra::create($data);

        return redirect()->route('admin.mitra.index')->with('success', 'Mitra berhasil ditambahkan.');
    }

    /** Hanya Superadmin dan Admin KiyNet yang boleh mengelola (tambah/edit/hapus) mitra. */
    private function ensureCanManage(): void
    {
        abort_unless(auth()->user()?->hasRole(['super_admin', 'admin']), 403, 'Hanya Superadmin dan Admin KiyNet yang dapat mengelola mitra.');
    }

    private function ensureCanManageUsers(): void
    {
        abort_unless(
            auth()->user()?->hasRole(['super_admin', 'admin']) || auth()->user()?->can('partner.users.manage'),
            403,
            'Anda tidak memiliki izin mengelola akun login mitra.'
        );
    }

    public function storeLoginUser(Request $request, Mitra $mitra): JsonResponse
    {
        $this->authorizeMitra($mitra);
        $this->ensureCanManageUsers();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $role = Role::firstOrCreate(['name' => 'mitra'], ['label' => 'Mitra']);

        $user = $mitra->users()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role_id' => $role->id,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json(['data' => $this->loginUserPayload($user)]);
    }

    public function updateLoginUser(Request $request, Mitra $mitra, User $user): JsonResponse
    {
        $this->authorizeMitra($mitra);
        $this->ensureCanManageUsers();
        abort_unless($user->mitra_id === $mitra->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (($data['password'] ?? null) === null) {
            unset($data['password']);
        }

        $user->update($data);

        return response()->json(['data' => $this->loginUserPayload($user)]);
    }

    public function destroyLoginUser(Request $request, Mitra $mitra, User $user): JsonResponse
    {
        $this->authorizeMitra($mitra);
        $this->ensureCanManageUsers();
        abort_unless($user->mitra_id === $mitra->id, 404);

        if ($user->id === $request->user()?->id) {
            return response()->json(['message' => 'Tidak dapat menghapus akun login sendiri.'], 422);
        }

        $user->delete();

        return response()->json(['data' => null]);
    }

    private function loginUserPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => (bool) $user->is_active,
        ];
    }

    public function show(Mitra $mitra): View
    {
        $this->authorizeMitra($mitra);

        $mitra->load(['cabang', 'users']);

        $pelangganQuery = $mitra->pelanggan()->with('langganan.paketInternet');

        $contracts = PartnerBandwidthContract::query()
            ->where('mitra_id', $mitra->id)
            ->orderByDesc('id')
            ->get();

        return view('admin.mitra.show', [
            'mitra' => $mitra,
            'pelanggan' => (clone $pelangganQuery)->orderByDesc('id')->get(),
            'stats' => [
                'pelanggan_total' => (clone $pelangganQuery)->count(),
                'pelanggan_active' => (clone $pelangganQuery)->active()->count(),
                'pelanggan_isolated' => (clone $pelangganQuery)->isolated()->count(),
                'committed_mbps' => (int) $contracts->sum('committed_mbps'),
                'contract_monthly' => (int) $contracts->sum(fn ($c) => (int) $c->committed_mbps * (int) $c->price_idr_per_mbps),
            ],
            'contracts' => $contracts,
        ]);
    }

    public function edit(Mitra $mitra): View
    {
        $this->authorizeMitra($mitra);

        return view('admin.mitra.edit', [
            'mitra' => $mitra,
            'cabang' => Cabang::orderBy('nama_cabang')->get(),
        ]);
    }

    public function update(Request $request, Mitra $mitra): RedirectResponse
    {
        $this->ensureCanManage();
        $this->authorizeMitra($mitra);

        $mitra->update($this->validated($request));

        return redirect()->route('admin.mitra.index')->with('success', 'Data mitra diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'nama_mitra' => ['required', 'string', 'max:150'],
            'nama_pic' => ['nullable', 'string', 'max:150'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'status' => ['required', 'in:pending,aktif,suspended,nonaktif'],
            'cabang_id' => ['nullable', 'integer', 'exists:cabang,id'],
            'area' => ['nullable', 'string', 'max:150'],
            // Form cepat di halaman index tidak mengirim kolom komisi; nilai
            // default dipakai agar validasi tetap ketat untuk nilai yang dikirim.
            'komisi_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'sistem_komisi' => ['nullable', 'in:persen,flat'],
            'saldo_komisi' => ['nullable', 'numeric', 'min:0'],
            'rekening_bank' => ['nullable', 'string', 'max:60'],
            'rekening_nomor' => ['nullable', 'string', 'max:60'],
            'rekening_nama' => ['nullable', 'string', 'max:120'],
        ]);

        $data['komisi_persen'] ??= 0;
        $data['sistem_komisi'] ??= 'persen';
        $data['saldo_komisi'] ??= 0;

        return $data;
    }

    private function scopedQuery()
    {
        $query = Mitra::query();

        if (! TenantContext::isCentral(auth()->user())) {
            $query->whereKey(auth()->user()?->mitra_id ?? 0);
        }

        return $query;
    }

    /** Mitra hanya boleh membuka data mitranya sendiri. */
    private function authorizeMitra(Mitra $mitra): void
    {
        if (TenantContext::isCentral(auth()->user())) {
            return;
        }

        abort_unless((int) $mitra->id === (int) (auth()->user()?->mitra_id ?? 0), 403);
    }
}
