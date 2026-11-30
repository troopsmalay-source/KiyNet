<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Network\Models\NasDevice;
use App\Domain\Network\Services\NetworkAuthorizer;
use App\Domain\Network\Services\RegisterRouterNas;
use App\Domain\Network\Services\RouterOsProbe;
use App\Domain\Network\Support\NasAddress;
use App\Domain\Network\Support\NetworkPermissions;
use App\Domain\Network\Validation\PrivateNasAddress;
use App\Http\Controllers\Controller;
use App\Models\Router;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin page for registering a real KiyNet router (MikroTik) as a RADIUS NAS.
 *
 * One form writes both `routers` (operator identity) and `nas_devices` (RADIUS
 * projection) through RegisterRouterNas, so nothing has to be entered twice.
 * The shared secret is shown exactly once, right after it is generated.
 */
class RouterNasController extends Controller
{
    public function index(Request $request, NetworkAuthorizer $authorizer): View
    {
        $authorizer->assertCentral($request->user(), NetworkPermissions::DEVICE_VIEW);

        $routers = Router::query()->orderBy('nama_router')->get();

        return view('admin.network.routers', [
            'routers' => $routers,
            'nasByRouter' => NasDevice::query()->whereNotNull('router_id')->get()->keyBy('router_id'),
            'secret' => session('router_nas.secret'),
            'secretNasCode' => session('router_nas.code'),
            'clientsBlock' => session('router_nas.clients_block'),
            'routerOsHints' => session('router_nas.routeros_hints', []),
            'radiusServer' => (string) config('network.radius.server_address', ''),
            'canManage' => $authorizer->permissions()->allows($request->user(), NetworkPermissions::DEVICE_MANAGE),
        ]);
    }

    public function store(Request $request, NetworkAuthorizer $authorizer, RegisterRouterNas $registrar): RedirectResponse
    {
        $user = $request->user();
        $authorizer->assertCentral($user, NetworkPermissions::DEVICE_MANAGE);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/'],
            'name' => ['required', 'string', 'max:120'],
            'site_label' => ['nullable', 'string', 'max:120'],
            // The address FreeRADIUS matches against the packet source
            // (`clients.conf` ipaddr). Public IPs are allowed; special-use IPs
            // and hostnames are rejected by the shared address rule.
            'management_ip' => ['required', 'string', 'max:45', new PrivateNasAddress()],
            'api_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'api_username' => ['nullable', 'string', 'max:120'],
            'api_password' => ['nullable', 'string', 'max:255'],
            'nas_identifier' => ['nullable', 'string', 'max:120'],
            'routeros_version' => ['nullable', 'string', 'max:40'],
            'model' => ['nullable', 'string', 'max:80'],
            'accounting_enabled' => ['nullable', 'boolean'],
            'interim_interval_seconds' => ['nullable', 'integer', 'min:60', 'max:3600'],
        ]);

        $data['management_ip'] = NasAddress::normalize($data['management_ip']);

        if (NasDevice::query()->where('code', $data['code'])->exists()
            || Router::query()->where('ip_address', $data['management_ip'])->exists()) {
            throw ValidationException::withMessages([
                'code' => 'Kode NAS sudah dipakai, atau alamat NAS sudah terdaftar sebagai router lain.',
            ]);
        }

        try {
            $result = $registrar->register($data, $user);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'code' => 'Router gagal didaftarkan: '.$exception->getMessage(),
            ]);
        }

        return redirect()->route('admin.network.routers.index')
            ->with('router_nas.secret', $result['secret'])
            ->with('router_nas.code', $result['nas']->code)
            ->with('router_nas.clients_block', $registrar->clientsConfBlock($result['nas'], $result['secret']))
            ->with('router_nas.routeros_hints', $registrar->routerOsHints($result['nas']))
            ->with('success', 'Router '.$result['router']->nama_router.' terdaftar sebagai NAS '.$result['nas']->code
                .' (routers #'.$result['router']->getKey().' + nas_devices #'.$result['nas']->getKey().').');
    }

    /**
     * Checks that the router's management address and port answer, then records
     * the successful contact in `last_seen_at` (a column accounting normally
     * fills). It never reads or reveals the RADIUS secret or the API password.
     *
     * This is reachability only, not proof of the RADIUS flow: no RouterOS API
     * login and no accounting packet are sent.
     */
    public function probe(Request $request, NasDevice $nas, NetworkAuthorizer $authorizer, RouterOsProbe $probe): RedirectResponse
    {
        $authorizer->assertCentral($request->user(), NetworkPermissions::DEVICE_MANAGE);

        $router = $nas->router;
        $port = (int) ($router?->api_port ?: config('network.routeros.port', 8728));

        if ($port < 1 || $port > 65535) {
            $port = 8728;
        }

        $result = $probe->probeThrottled((int) $nas->getKey(), $nas->management_ip, $port);

        if ($result['throttled']) {
            return back()->withErrors(['probe' => $result['message']]);
        }

        if (! $result['ok']) {
            return back()->withErrors(['probe' => 'NAS '.$nas->code.': '.$result['message']]);
        }

        $nas->forceFill(['last_seen_at' => now()])->save();

        return back()->with('success', 'NAS '.$nas->code.': '.$result['message']
            .' ('.$result['latency_ms'].' ms). Alamat & port api terjangkau, tetapi alur RADIUS/accounting belum terbukti sampai router mengirim paket.');
    }

    /**
     * Re-shows the generated credentials block for an existing NAS.
     *
     * Only NAS created through this page have an encrypted secret stored here;
     * reference-based NAS must be managed by their external secret store.
     */
    public function rotateSecret(Request $request, NasDevice $nas, NetworkAuthorizer $authorizer, RegisterRouterNas $registrar): RedirectResponse
    {
        $authorizer->assertCentral($request->user(), NetworkPermissions::DEVICE_MANAGE);

        if (blank($nas->radius_secret_encrypted)) {
            return back()->withErrors([
                'nas' => 'NAS '.$nas->code.' memakai referensi secret eksternal; rotasi dilakukan di secret store-nya.',
            ]);
        }

        $secret = $registrar->rotateSecret($nas);

        return redirect()->route('admin.network.routers.index')
            ->with('router_nas.secret', $secret)
            ->with('router_nas.code', $nas->code)
            ->with('router_nas.clients_block', $registrar->clientsConfBlock($nas, $secret))
            ->with('router_nas.routeros_hints', $registrar->routerOsHints($nas))
            ->with('success', 'Secret RADIUS untuk '.$nas->code.' diputar. Perbarui blok clients.conf dan /radius di router sebelum secret lama dihapus.');
    }
}
