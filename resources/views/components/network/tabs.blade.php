@props(['active' => null])

@php
    // `roles` mirrors the role middleware on each route in routes/web.php. A tab
    // is shown only to roles that can actually open it: the permission catalog
    // alone is broader than the route guards (e.g. `network_operator` holds
    // `network.session.view` but `network/operator` admits only super_admin and
    // admin), which used to send operators into a 403 page.
    $tabs = [
        // The summary shows central figures (every NAS, every session), so it is
        // central-only: partners get the partner usage page instead.
        ['key' => 'widget', 'label' => 'Ringkasan', 'icon' => 'bi-grid-1x2', 'route' => 'admin.network.widget', 'permission' => 'network.usage.view', 'roles' => ['super_admin', 'admin']],
        ['key' => 'operator', 'label' => 'Panel operator', 'icon' => 'bi-sliders', 'route' => 'admin.network.operator', 'permission' => 'network.session.view', 'roles' => ['super_admin', 'admin']],
        ['key' => 'routers', 'label' => 'Router & NAS', 'icon' => 'bi-router', 'route' => 'admin.network.routers.index', 'permission' => 'network.device.view', 'roles' => ['super_admin', 'admin', 'network_operator']],
        ['key' => 'partner', 'label' => 'Pemakaian mitra', 'icon' => 'bi-graph-up', 'route' => 'admin.network.partner', 'permission' => 'network.usage.view', 'roles' => ['super_admin', 'admin', 'mitra', 'mitra_admin', 'mitra_billing', 'mitra_operator']],
    ];

    $permissions = \App\Domain\Network\Support\NetworkPermissions::fromConfig();
    $user = auth()->user();
@endphp

{{-- Shared navigation for the network module. Every network page renders it so
     no page is a dead end: each page reaches all of its siblings in one click. --}}
<nav class="dash-tabs" aria-label="Navigasi jaringan">
    @foreach ($tabs as $tab)
        @if ($user && $permissions->allows($user, $tab['permission']) && $user->hasRole($tab['roles']))
            <a class="dash-tab dash-tab--{{ $tab['key'] }} {{ $active === $tab['key'] ? 'is-active' : '' }}"
               href="{{ route($tab['route']) }}"
               @if ($active === $tab['key']) aria-current="page" @endif>
                <i class="bi {{ $tab['icon'] }}" aria-hidden="true"></i><span>{{ $tab['label'] }}</span>
            </a>
        @endif
    @endforeach
</nav>
