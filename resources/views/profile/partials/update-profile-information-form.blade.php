<section>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data">
        @csrf
        @method('patch')

        {{-- Foto profil --}}
        <div class="text-center mb-4">
            <div class="profile-avatar mb-2" id="profileAvatarPreview">
                @if ($user->profile_photo_path)
                    <img src="{{ $user->photo_url }}" alt="{{ $user->name }}">
                @else
                    <span>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                @endif
            </div>
            <label class="btn btn-sm btn-outline-primary" for="profile_photo">
                <i class="bi bi-camera"></i> Pilih Foto
            </label>
            <input id="profile_photo" name="profile_photo" type="file" accept="image/png,image/jpeg,image/webp" class="d-none">
            <div class="hint mt-1">JPG, PNG, atau WEBP maks 2 MB</div>

            @error('profile_photo')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="set-grid">
            <div class="set-field">
                <label class="form-label" for="name">Nama</label>
                <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name">
                <x-input-error class="mt-1" :messages="$errors->get('name')" />
            </div>

            <div class="set-field">
                <label class="form-label" for="email">Alamat email</label>
                <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $user->email) }}" required autocomplete="username">
                <x-input-error class="mt-1" :messages="$errors->get('email')" />

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <span class="hint">
                        Alamat email Anda belum diverifikasi.
                        <button form="send-verification" class="btn btn-sm btn-outline-primary">Kirim ulang verifikasi</button>
                    </span>

                    @if (session('status') === 'verification-link-sent')
                        <span class="hint" style="color:#15803d">Tautan verifikasi baru telah dikirim ke alamat email Anda.</span>
                    @endif
                @endif
            </div>
        </div>

        <div class="d-flex align-items-center gap-3 mt-3">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Simpan perubahan</button>

            @if (session('status') === 'profile-updated')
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

    <script>
        (() => {
            const input = document.getElementById('profile_photo');
            const box = document.getElementById('profileAvatarPreview');
            // Avatar di topbar (dropdown) — ikut berubah saat pratinjau sebelum disimpan.
            const topbarAvatar = document.querySelector('.topbar .profile-button .avatar');
            if (!input || !box) return;

            const applyPreview = (url) => {
                box.innerHTML = `<img src="${url}" alt="Pratinjau foto">`;
                if (topbarAvatar) {
                    topbarAvatar.innerHTML = `<img src="${url}" alt="Avatar">`;
                }
            };

            input.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (e) => applyPreview(e.target.result);
                reader.readAsDataURL(file);
            });
        })();
    </script>
</section>
