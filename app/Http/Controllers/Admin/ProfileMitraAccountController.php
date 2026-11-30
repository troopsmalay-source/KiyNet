<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mitra;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Kelola akun login Mitra (partner) dari halaman profil.
 *
 * Hak akses:
 * - super_admin/admin: lihat & kelola (tambah/toggle/hapus) semua akun mitra.
 * - mitra: lihat akun milik mitranya sendiri, tambah Admin Mitra untuk
 *   mitranya sendiri, dan hapus Admin Mitra miliknya (bukan dirinya sendiri).
 */
class ProfileMitraAccountController extends Controller
{
    /** Pemohon boleh mengelola seluruh mitra (bukan hanya miliknya)? */
    private function isFullManager(Request $request): bool
    {
        return $request->user()?->hasRole(['super_admin', 'admin']);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $fullManager = $this->isFullManager($request);
        $isMitra = $user->hasRole('mitra');
        abort_unless($fullManager || ($isMitra && $user->mitra_id), 403);

        // Mitra hanya boleh menambah Admin Mitra untuk mitranya sendiri.
        if ($isMitra) {
            $request->merge(['mitra_id' => $user->mitra_id]);
        }

        $data = $request->validate([
            'mitra_id' => ['required', 'integer', 'exists:mitra,id'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Akun yang dibuat selalu adalah Admin Mitra.
        $role = Role::firstOrCreate(['name' => 'mitra'], ['label' => 'Mitra']);
        $mitra = Mitra::findOrFail($data['mitra_id']);

        // Mitra tak boleh menulis ke mitra orang lain (pertahanan kedua).
        if ($isMitra && (int) $mitra->id !== (int) $user->mitra_id) {
            abort(403);
        }

        $created = $mitra->users()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role_id' => $role->id,
            'is_active' => $data['is_active'] ?? true,
            'is_admin_mitra' => true,
        ]);

        return redirect()->route('profile.edit')
            ->with('status', 'mitra-user-created')
            ->with('mitra_user_email', $created->email);
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAccount($request, $user);
        abort_unless($user->id !== $request->user()?->id, 422, 'Tidak dapat menonaktifkan akun sendiri.');

        $user->update(['is_active' => ! $user->is_active]);

        return redirect()->route('profile.edit')->with('status', 'mitra-user-updated');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAccount($request, $user);
        abort_unless($user->id !== $request->user()?->id, 422, 'Tidak dapat menghapus akun sendiri.');

        // Hapus foto profil dari disk bila ada, agar tidak menumpuk.
        if ($user->profile_photo_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($user->profile_photo_path);
        }
        $user->delete();

        return redirect()->route('profile.edit')->with('status', 'mitra-user-deleted');
    }

    /** Hapus banyak akun sekaligus dari checkbox. Menghormati hak per-akun. */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']]);

        $fullManager = $this->isFullManager($request);
        $requester = $request->user();
        $deleted = 0;

        User::whereIn('id', $data['ids'])->where('id', '!=', $requester->id)->chunkById(100, function ($accounts) use ($fullManager, $requester, &$deleted) {
            foreach ($accounts as $acct) {
                if ($acct->role?->name !== 'mitra') {
                    continue;
                }
                // Mitra hanya boleh menghapus Admin Mitra miliknya sendiri.
                $allowed = $fullManager
                    || ($requester->hasRole('mitra') && $requester->mitra_id
                        && (int) $acct->mitra_id === (int) $requester->mitra_id
                        && $acct->is_admin_mitra);
                if (! $allowed) {
                    continue;
                }
                if ($acct->profile_photo_path) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($acct->profile_photo_path);
                }
                $acct->delete();
                $deleted++;
            }
        });

        return redirect()->route('profile.edit')->with('status', 'mitra-user-deleted')->with('deleted_count', $deleted);
    }

    /**
     * Izinkan aksi bila pemohon admin penuh, ATAU mitra yang memegang akun
     * milik mitranya sendiri.
     */
    private function authorizeAccount(Request $request, User $target): void
    {
        abort_unless($target->role?->name === 'mitra', 404);

        if ($this->isFullManager($request)) {
            return;
        }

        $requester = $request->user();
        abort_unless($requester->hasRole('mitra') && $requester->mitra_id, 403);
        abort_unless((int) $target->mitra_id === (int) $requester->mitra_id, 403);
    }
}
