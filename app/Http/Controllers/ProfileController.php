<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Mitra;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        // Riwayat login diambil dari sesi database: satu baris per perangkat
        // yang masih mengingat sesi, diurutkan dari yang terakhir aktif.
        $logins = collect();
        if (config('session.driver') === 'database') {
            $logins = DB::table('sessions')
                ->where('user_id', $user->getKey())
                ->orderByDesc('last_activity')
                ->limit(20)
                ->get()
                ->map(fn ($row) => (object) [
                    'ip_address' => $row->ip_address,
                    'user_agent' => $row->user_agent,
                    'last_activity' => \Illuminate\Support\Carbon::createFromTimestamp($row->last_activity),
                    'is_current' => hash_equals((string) $request->session()->getId(), (string) $row->id),
                ]);
        }

        // Superadmin/admin: kelola akun login semua mitra + admin mitra.
        // Mitra: lihat akun milik mitranya sendiri, tambah & hapus Admin Mitra miliknya.
        $canManageMitraAccounts = $user->hasRole(['super_admin', 'admin']);
        $isMitra = $user->hasRole('mitra');

        $mitras = $canManageMitraAccounts ? Mitra::orderBy('nama_mitra')->get(['id', 'nama_mitra']) : collect();

        if ($canManageMitraAccounts) {
            $mitraAccountsQuery = User::query()
                ->whereHas('role', fn ($q) => $q->where('name', 'mitra'))
                ->with('mitra:id,nama_mitra')
                ->orderBy('name');
        } elseif ($isMitra && $user->mitra_id) {
            // Tabel untuk mitra: hanya Admin Mitra miliknya yang ditambahkan.
            $mitraAccountsQuery = $user->mitra->users()
                ->whereHas('role', fn ($q) => $q->where('name', 'mitra'))
                ->where('is_admin_mitra', true)
                ->with('mitra:id,nama_mitra')
                ->orderBy('name');
        } else {
            $mitraAccountsQuery = null;
        }

        $mitraAccounts = $mitraAccountsQuery ? $mitraAccountsQuery->get() : collect();
        $canAddAdminMitra = $canManageMitraAccounts || ($isMitra && $user->mitra_id);

        // Hak hapus: admin semua; mitra hanya akun Admin Mitra miliknya (bukan dirinya).
        foreach ($mitraAccounts as $acct) {
            $acct->can_delete = $canManageMitraAccounts
                || ($isMitra && (int) $acct->mitra_id === (int) $user->mitra_id
                    && $acct->is_admin_mitra && (int) $acct->id !== (int) $user->id);
        }

        return view('profile.edit', [
            'user' => $user,
            'logins' => $logins,
            'canManageMitraAccounts' => $canManageMitraAccounts,
            'canViewMitraAccounts' => $canManageMitraAccounts || $mitraAccounts->isNotEmpty(),
            'canAddAdminMitra' => $canAddAdminMitra,
            'mitras' => $mitras,
            'mitraAccounts' => $mitraAccounts,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        // Foto profil: simpan file dan hapus foto lama agar disk tidak menumpuk.
        if ($request->hasFile('profile_photo')) {
            $request->validate([
                'profile_photo' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ]);

            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $user->profile_photo_path = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
