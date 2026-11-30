<?php

namespace App\Domain\Network\Services;

use App\Domain\Network\Models\NasDevice;
use App\Domain\Network\Support\NasAddress;
use App\Models\Router;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Creates one KiyNet router from a single operator form.
 *
 * The router record (`routers`) is the operator-facing identity; the NAS record
 * (`nas_devices`) is what the RADIUS/accounting projection, the outbox and the
 * accounting ingestor read. Both are written in one transaction so an operator
 * never enters the same device twice and the two never drift apart.
 *
 * The RADIUS shared secret is generated here, encrypted at rest, and returned
 * once to the caller: the FreeRADIUS `clients.conf` block must be published to
 * the AAA node by an operator, and this application deliberately cannot read
 * the secret back for display later.
 */
final class RegisterRouterNas
{
    public const SECRET_BYTES = 24;

    /**
     * @param  array<string, mixed>  $data  validated form input
     * @return array{router: Router, nas: NasDevice, secret: string}
     */
    public function register(array $data, User $actor): array
    {
        // The form and the API already validate this, but agents and commands
        // call this service too. A hostname or a public address here would
        // produce a clients.conf block that can never match a packet source, so
        // refuse it at the point that writes the address.
        NasAddress::assertAcceptable((string) $data['management_ip']);
        $data['management_ip'] = NasAddress::normalize((string) $data['management_ip']);

        return DB::transaction(function () use ($data, $actor) {
            $router = Router::query()->create([
                'nama_router' => $data['name'],
                'lokasi' => $data['site_label'] ?? null,
                'ip_address' => $data['management_ip'],
                'api_port' => (int) ($data['api_port'] ?? config('network.routeros.port', 8728)),
                'username' => (string) ($data['api_username'] ?? ''),
                'password_encrypted' => (string) ($data['api_password'] ?? ''),
                'identity' => $data['nas_identifier'] ?? $data['code'],
                'radius_nas_identifier' => $data['nas_identifier'] ?? null,
                'jenis' => 'pppoe',
                'status' => 'aktif',
            ]);

            $secret = $this->generateSecret();

            $nas = NasDevice::query()->create([
                'router_id' => $router->getKey(),
                'code' => $data['code'],
                'name' => $data['name'],
                'management_ip' => $data['management_ip'],
                'nas_identifier' => $data['nas_identifier'] ?? null,
                'site_label' => $data['site_label'] ?? null,
                'routeros_version' => $data['routeros_version'] ?? null,
                'model' => $data['model'] ?? null,
                'status' => 'active',
                'accounting_enabled' => (bool) ($data['accounting_enabled'] ?? true),
                'interim_interval_seconds' => (int) ($data['interim_interval_seconds'] ?? 300),
                'radius_secret_encrypted' => Crypt::encryptString($secret),
                'radius_secret_rotated_at' => Carbon::now(),
                'last_seen_at' => null,
            ]);

            return ['router' => $router, 'nas' => $nas, 'secret' => $secret];
        });
    }

    public function rotateSecret(NasDevice $nas): string
    {
        $secret = $this->generateSecret();

        $nas->forceFill([
            'radius_secret_encrypted' => Crypt::encryptString($secret),
            'radius_secret_rotated_at' => Carbon::now(),
        ])->save();

        return $secret;
    }

    /**
     * The block to paste into the AAA node's clients file, in the shape of
     * infra/radius/clients.conf.template. Never persisted or logged.
     */
    public function clientsConfBlock(NasDevice $nas, string $secret): string
    {
        return implode(PHP_EOL, [
            'client '.$nas->code.' {',
            '    ipaddr          = '.$nas->management_ip,
            '    secret          = '.$secret,
            '    require_message_authenticator = no   # verify per RouterOS version in lab',
            '    nas_type        = other',
            '    shortname       = '.$nas->code,
            '}',
        ]);
    }

    /**
     * RouterOS-side commands the operator must apply for this NAS to send AAA
     * traffic to the central FreeRADIUS server.
     *
     * @return array<int, string>
     */
    public function routerOsHints(NasDevice $nas): array
    {
        $server = (string) config('network.radius.server_address', '');

        return [
            '/radius add service=ppp address='.($server !== '' ? $server : '<IP-server-AAA-KiyNet>')
                .' secret=*** timeout=3s accounting-port=1813 authentication-port=1812',
            '/ppp aaa set use-radius=yes accounting=yes interim-update='
                .(int) $nas->interim_interval_seconds.'s',
            '/radius incoming set accept=yes   # hanya jika CoA/Disconnect akan diaktifkan',
        ];
    }

    private function generateSecret(): string
    {
        $secret = rtrim(strtr(base64_encode(random_bytes(self::SECRET_BYTES)), '+/', 'Az'), '=');

        if (strlen($secret) < 32) {
            throw new RuntimeException('Secret RADIUS yang dihasilkan terlalu pendek.');
        }

        return $secret;
    }
}
