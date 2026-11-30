<x-guest-layout>
    <div class="auth-heading">
        <p>AKSES ADMINISTRATOR</p>
        <h1>Masuk ke akun</h1>
        <span>Kelola operasional KiNet eBilling Anda.</span>
    </div>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Alamat email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Kata sandi" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">Ingat saya</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="text-sm text-gray-600 hover:text-gray-900" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif

            <x-primary-button class="ms-3">
                Masuk
            </x-primary-button>
        </div>
    </form>

    <div class="demo-accounts" id="demoAccounts">
        <p class="demo-accounts-title">Akun demo — klik untuk isi otomatis</p>
        <div class="demo-accounts-grid">
            @foreach ([
                ['level' => 'Superadmin', 'desc' => 'Akses penuh', 'email' => 'superadmin@kiynet.id'],
                ['level' => 'Admin KiyNet', 'desc' => 'Kelola operasional', 'email' => 'admin@kiynet.id'],
                ['level' => 'Mitra A', 'desc' => 'Medan Kota', 'email' => 'mitra.a@kiynet.id'],
                ['level' => 'Mitra B', 'desc' => 'Medan Utara', 'email' => 'mitra.b@kiynet.id'],
                ['level' => 'Mitra C', 'desc' => 'Deli Serdang', 'email' => 'mitra.c@kiynet.id'],
                ['level' => 'Admin Mitra A', 'desc' => 'Operator Medan Kota', 'email' => 'admin.mitra.a@kiynet.id'],
                ['level' => 'Admin Mitra B', 'desc' => 'Operator Medan Utara', 'email' => 'admin.mitra.b@kiynet.id'],
                ['level' => 'Admin Mitra C', 'desc' => 'Operator Deli Serdang', 'email' => 'admin.mitra.c@kiynet.id'],
            ] as $acc)
                <button type="button" class="demo-account-btn" data-email="{{ $acc['email'] }}">
                    <span class="demo-account-level">{{ $acc['level'] }}</span>
                    <span class="demo-account-desc">{{ $acc['desc'] }}</span>
                </button>
            @endforeach
        </div>
        <p class="demo-accounts-hint">Kata sandi semua akun: <strong>Demo123!</strong></p>
    </div>

    <script>
        (() => {
            const password = 'Demo123!';
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            document.querySelectorAll('.demo-account-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    emailInput.value = btn.dataset.email;
                    passwordInput.value = password;
                    emailInput.dispatchEvent(new Event('input', { bubbles: true }));
                    passwordInput.dispatchEvent(new Event('input', { bubbles: true }));
                    emailInput.focus();
                });
            });
        })();
    </script>
</x-guest-layout>
