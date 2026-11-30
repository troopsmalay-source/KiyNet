<aside class="app-sidebar" id="appSidebar">
    <a class="brand-lockup" href="{{ route('admin.dashboard') }}" aria-label="KiyNet eBilling, dashboard">
        <img class="brand-logo" src="{{ asset('assets/images/kinet-logo-white.svg') }}" alt="kiynet — PT Kreasi Indokarya Network">
    </a>

    <div class="sidebar-menu">
        <div class="sidebar-section-label">MENU UTAMA</div>
        <nav class="sidebar-nav" aria-label="Navigasi utama">
        @php
            $user = auth()->user();
            $can = fn (string ...$perms) => $user && collect($perms)->contains(fn ($p) => $user->can($p));
        @endphp
        @if ($can('customer.view', 'invoice.view', 'laporan.view', 'audit.view', 'settings.manage', 'pajak.view', 'partner.view', 'package.manage', 'registrasi.view'))
        <a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
            <i class="bi bi-grid-1x2"></i><span>Dashboard</span>
        </a>
        @endif
        @if ($can('customer.view', 'pelanggan.view'))
        <a class="sidebar-link {{ request()->routeIs('admin.pelanggan.*') ? 'active' : '' }}" href="{{ route('admin.pelanggan.index') }}">
            <i class="bi bi-person-vcard"></i><span>Data Pelanggan</span>
        </a>
        @endif
        @if ($can('partner.view'))
        <a class="sidebar-link {{ request()->routeIs('admin.mitra.*') ? 'active' : '' }}" href="{{ route('admin.mitra.index') }}">
            <i class="bi bi-person-badge"></i><span>Data Mitra</span>
        </a>
        @endif
        {{-- Menu Data Cabang / Area disembunyikan sementara. Halaman & route tetap aktif. --}}
        {{--
        @if ($can('cabang.view'))
        <a class="sidebar-link {{ request()->routeIs('admin.cabang-area.*') ? 'active' : '' }}" href="{{ route('admin.cabang-area.index') }}">
            <i class="bi bi-diagram-3"></i><span>Data Cabang / Area</span>
        </a>
        @endif
        --}}
        @if ($can('package.manage', 'package.view'))
        <a class="sidebar-link {{ request()->routeIs('admin.packages.*', 'admin.paket.*') ? 'active' : '' }}" href="{{ route('admin.packages.index') }}">
            <i class="bi bi-box-seam"></i><span>Produk &amp; Paket Internet</span>
        </a>
        @endif
        @if ($can('registrasi.view', 'subscription.view'))
        <a class="sidebar-link {{ request()->routeIs('admin.langganan.*') ? 'active' : '' }}" href="{{ route('admin.langganan.index') }}">
            <i class="bi bi-person-check"></i><span>Registrasi / Aktivasi</span>
        </a>
        @endif
        @if ($can('invoice.view'))
        <a class="sidebar-link {{ request()->routeIs('admin.tagihan.*', 'admin.billing.*') ? 'active' : '' }}" href="{{ route('admin.billing.index') }}">
            <i class="bi bi-receipt-cutoff"></i><span>Tagihan &amp; Invoice</span>
        </a>
        @endif
        @if ($can('pajak.view'))
        <a class="sidebar-link {{ request()->routeIs('admin.pajak.*') ? 'active' : '' }}" href="{{ route('admin.pajak.index') }}">
            <i class="bi bi-file-earmark-text"></i><span>Pajak</span>
        </a>
        @endif
        @if ($can('laporan.view'))
        <a class="sidebar-link {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}" href="{{ route('admin.laporan.index') }}">
            <i class="bi bi-bar-chart-line"></i><span>Laporan</span>
        </a>
        @endif
        @if ($can('settings.manage'))
        <a class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}">
            <i class="bi bi-gear"></i><span>Pengaturan Sistem</span>
        </a>
        @endif
        @if ($can('audit.view'))
        <a class="sidebar-link {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}" href="{{ route('admin.audit.index') }}">
            <i class="bi bi-clock-history"></i><span>Audit Log</span>
        </a>
        @endif
        @if (auth()->user()?->hasRole(['super_admin', 'admin', 'network_operator']))
            <a class="sidebar-link {{ request()->routeIs('admin.network.routers.*') ? 'active' : '' }}" href="{{ route('admin.network.routers.index') }}">
                <i class="bi bi-hdd-network"></i><span>Integrasi MikroTik</span>
            </a>
        @endif
        @if ($networkEntry = \App\Domain\Network\Support\NetworkMenu::entryFor(auth()->user()))
            <a class="sidebar-link {{ request()->routeIs('admin.network.*') && ! request()->routeIs('admin.network.routers.*') ? 'active' : '' }}" href="{{ route($networkEntry) }}">
                <i class="bi bi-broadcast-pin"></i><span>Jaringan &amp; RADIUS</span>
            </a>
        @endif
        </nav>
    </div>

    <form class="sidebar-logout" method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="sidebar-link" type="submit"><i class="bi bi-box-arrow-left"></i><span>Logout</span></button>
    </form>
</aside>
