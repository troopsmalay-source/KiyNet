<section>
    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')

        <div>
            <div class="set-field">
                <label class="form-label" for="update_password_current_password">Kata sandi saat ini</label>
                <input id="update_password_current_password" name="current_password" type="password" class="form-control" autocomplete="current-password">
                <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1" />
            </div>

            <div class="set-field mt-3">
                <label class="form-label" for="update_password_password">Kata sandi baru</label>
                <input id="update_password_password" name="password" type="password" class="form-control" autocomplete="new-password">
                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1" />
            </div>

            <div class="set-field mt-3">
                <label class="form-label" for="update_password_password_confirmation">Konfirmasi kata sandi</label>
                <input id="update_password_password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password">
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1" />
            </div>
        </div>

        <div class="d-flex align-items-center gap-3 mt-3">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Simpan perubahan</button>

            @if (session('status') === 'password-updated')
                <span
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-muted small"
                >Tersimpan.</span>
            @endif
        </div>
    </form>
</section>
