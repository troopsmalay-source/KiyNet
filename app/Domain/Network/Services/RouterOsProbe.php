<?php

namespace App\Domain\Network\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Reachability probe for a registered KiyNet router.
 *
 * This is a TCP connect check: it answers "is something listening on the API
 * port of this router right now" and nothing more. It deliberately does not log
 * in. The RouterOS API cannot be verified without lab evidence (see
 * UnavailableRouterOsClient), the API user on the router may be a read-only
 * account, and a failed login would make RouterOS add the address to its
 * firewall blacklist, blocking the real gateway later.
 *
 * Consequences, on purpose:
 *  - it never reads, decrypts or returns the RADIUS secret or the API password
 *    (there is no code path here that touches them);
 *  - a success proves the management address and port are reachable from the
 *    application host, not that RADIUS accounting is flowing from the router.
 */
class RouterOsProbe
{
    public function __construct(private readonly int $timeoutSeconds = 3)
    {
    }

    /**
     * @return array{ok: bool, latency_ms: int|null, message: string}
     */
    public function probe(string $host, int $port): array
    {
        $started = microtime(true);
        $errorNumber = 0;
        $errorMessage = '';

        $socket = @stream_socket_client(
            'tcp://'.$host.':'.$port,
            $errorNumber,
            $errorMessage,
            max(1, $this->timeoutSeconds),
        );

        if ($socket === false) {
            return [
                'ok' => false,
                'latency_ms' => null,
                'message' => sprintf('Tidak bisa terhubung ke %s:%d (%s).', $host, $port, $errorMessage !== '' ? $errorMessage : 'timeout'),
            ];
        }

        fclose($socket);

        return [
            'ok' => true,
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            'message' => sprintf('%s:%d menjawab.', $host, $port),
        ];
    }

    /**
     * One probe per NAS per minute: an operator refreshing the page must not turn
     * into a port scan of a production router.
     *
     * @return array{ok: bool, latency_ms: int|null, message: string, throttled: bool}
     */
    public function probeThrottled(int $nasId, string $host, int $port): array
    {
        $key = 'network:router-probe:'.$nasId;

        if (Cache::has($key)) {
            return [
                'ok' => false,
                'latency_ms' => null,
                'message' => 'Uji koneksi baru saja dijalankan untuk NAS ini; tunggu satu menit.',
                'throttled' => true,
            ];
        }

        Cache::put($key, true, 60);

        return $this->probe($host, $port) + ['throttled' => false];
    }
}
