<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Models\PaketInternet;
use App\Support\DataTableResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Str;

class PaketInternetController extends Controller {
    public function index(Request $request): View|JsonResponse {
        $query = PaketInternet::query();

        if ($request->ajax()) {
            if (in_array((string) $request->input('status'), ['0', '1'], true)) {
                $query->where('is_active', (bool) $request->input('status'));
            }

            return DataTableResponse::from(
                $request,
                $query,
                fn ($filtered, string $search) => $filtered->where(function ($where) use ($search) {
                    $pattern = '%'.$search.'%';
                    $where->where('kode_paket', 'ilike', $pattern)
                        ->orWhere('nama_paket', 'ilike', $pattern)
                        ->orWhere('deskripsi', 'ilike', $pattern)
                        ->orWhere('profile_jaringan', 'ilike', $pattern);
                }),
                [
                    'kode_paket' => 'kode_paket',
                    'nama_paket' => 'nama_paket',
                    'download_mbps' => 'download_mbps',
                    'upload_mbps' => 'upload_mbps',
                    'harga' => 'harga',
                    'is_active' => 'is_active',
                ],
                fn (PaketInternet $paket) => [
                    'id' => $paket->id,
                    'kode_paket' => $paket->kode_paket,
                    'nama_paket' => $paket->nama_paket,
                    'download_mbps' => $paket->download_mbps,
                    'upload_mbps' => $paket->upload_mbps,
                    'harga' => $paket->harga,
                    'is_active' => $paket->is_active,
                    'is_promo' => $paket->is_promo,
                    'promo_label' => $paket->is_promo
                        ? 'Rp '.number_format((float) ($paket->harga_promo ?? $paket->harga), 0, ',', '.').($paket->promo_selesai ? ' s.d. '.$paket->promo_selesai->locale('id')->translatedFormat('d M Y') : '')
                        : null,
                    'show_url' => route('admin.paket.show', $paket->id),
                    'edit_url' => route('admin.paket.edit', $paket->id),
                ],
            );
        }

        return view('admin.paket.index', [
            'summary' => [
                'total' => PaketInternet::count(),
                'active' => PaketInternet::where('is_active', true)->count(),
                'inactive' => PaketInternet::where('is_active', false)->count(),
                'promo' => PaketInternet::where('is_promo', true)->count(),
                'subscriptions' => Langganan::count(),
            ],
        ]);
    }

    public function create(): View {
        return view('admin.paket.create');
    }

    public function store(Request $request): RedirectResponse {
        $data = self::validated($request);
        $data['kode_paket'] = 'PK-'.Str::upper(Str::random(7));
        PaketInternet::create($data);

        return redirect()->route('admin.paket.index')->with('success', 'Paket internet berhasil ditambahkan.');
    }

    public function show(Request $request, PaketInternet $paket): View {
        $langgananAktif = Langganan::where('paket_internet_id', $paket->id)->where('status', 'aktif')->count();

        return view('admin.paket.show', [
            'paket' => $paket,
            'langgananAktif' => $langgananAktif,
            'totalLangganan' => Langganan::where('paket_internet_id', $paket->id)->count(),
        ]);
    }

    public function edit(PaketInternet $paket): View {
        return view('admin.paket.edit', compact('paket'));
    }

    public function update(Request $request, PaketInternet $paket): RedirectResponse {
        $data = self::validated($request);
        $paket->update($data);

        return redirect()->route('admin.paket.index')->with('success', 'Paket diperbarui. Langganan & tagihan yang sudah terbit tetap memakai harga snapshot masing-masing.');
    }

    /** Hapus beberapa paket sekaligus. Paket yang masih dipakai langganan di-skip (FK restrict). */
    public function bulkDelete(Request $request): RedirectResponse {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $used = Langganan::query()->whereIn('paket_internet_id', $data['ids'])->distinct()->pluck('paket_internet_id')->all();
        $deletable = array_values(array_diff($data['ids'], $used));

        $deleted = $deletable === [] ? 0 : PaketInternet::query()->whereIn('id', $deletable)->delete();
        $skipped = count($used);

        if ($deleted === 0) {
            return back()->withErrors(['ids' => $skipped > 0
                ? 'Paket tidak bisa dihapus karena masih dipakai oleh '.$skipped.' langganan. Nonaktifkan paket sebagai gantinya.'
                : 'Tidak ada paket yang bisa dihapus.']);
        }

        $message = $deleted.' paket berhasil dihapus.';
        if ($skipped > 0) {
            $message .= ' '.$skipped.' paket di-skip karena masih dipakai langganan.';
        }

        return back()->with('success', $message);
    }

    /** @return array<string, mixed> */
    private static function validated(Request $request): array {
        return $request->validate([
            'nama_paket' => 'required|string|max:100',
            'download_mbps' => 'nullable|integer|min:1',
            'upload_mbps' => 'nullable|integer|min:1',
            'harga' => 'required|numeric|min:0',
            'harga_instalasi' => 'nullable|numeric|min:0',
            'biaya_perangkat' => 'nullable|numeric|min:0',
            'profile_jaringan' => 'nullable|string|max:100',
            'vlan_id' => 'nullable|integer|min:1|max:4094',
            'prorata' => 'required|boolean',
            'pajak_persen' => 'nullable|numeric|min:0|max:100',
            'masa_aktif_hari' => 'required|integer|min:1',
            'komisi_mitra' => 'nullable|numeric|min:0',
            'is_active' => 'required|boolean',
            'is_promo' => 'required|boolean',
            'promo_mulai' => 'nullable|date',
            'promo_selesai' => 'nullable|date|after_or_equal:promo_mulai',
            'harga_promo' => 'nullable|required_if:is_promo,1|numeric|min:0',
            'biaya_tambahan' => 'nullable|numeric|min:0',
            'denda_keterlambatan' => 'nullable|numeric|min:0',
            'biaya_relokasi' => 'nullable|numeric|min:0',
            'deskripsi' => 'nullable|string',
        ]) + ['deskripsi' => null];
    }
}
