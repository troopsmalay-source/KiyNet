<section class="space-y-3">
    <p class="text-muted small">
        Setelah akun dihapus, seluruh data akan dihapus secara permanen. Pastikan Anda menyimpan informasi yang masih diperlukan.
    </p>

    <button type="button" class="btn btn-danger" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
        <i class="bi bi-trash3 me-1"></i> Hapus akun
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h5 class="modal-title fw-bold">
                Apakah Anda yakin ingin menghapus akun?
            </h5>

            <p class="mt-2 text-muted small">
                Tindakan ini tidak dapat dibatalkan. Masukkan kata sandi untuk mengonfirmasi penghapusan akun.
            </p>

            <div class="set-field mt-3">
                <label class="form-label" for="password">Kata sandi</label>
                <input id="password" name="password" type="password" class="form-control" placeholder="Kata sandi">
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1" />
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <button type="button" class="btn btn-outline-secondary" x-on:click="$dispatch('close')">Batal</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash3 me-1"></i> Hapus akun</button>
            </div>
        </form>
    </x-modal>
</section>
