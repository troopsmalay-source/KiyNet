<?php

namespace App\Domain\Network\Services;

use App\Domain\Network\Exceptions\NetworkProjectionUnavailable;
use App\Domain\Network\Models\NetworkAccessAssignment;
use App\Domain\Network\Models\NetworkPolicyAudit;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Enrolls (or rotates) a PPPoE credential in the FreeRADIUS SQL schema.
 *
 * Deliberately separate from RadiusSqlProjectionGateway: that adapter only
 * manages authorization policy and must never see credential material. The
 * secret is written to radcheck (FreeRADIUS requires it in cleartext for PAP)
 * and never appears in audit rows, the outbox, or application logs.
 *
 * Requires NETWORK_DRIVER=radius, RADIUS_DB_CONNECTION and
 * RADIUS_MANAGE_CREDENTIALS=true; otherwise it refuses instead of silently
 * pretending a subscriber can authenticate.
 */
final class PppoeCredentialEnroller
{
    /**
     * @throws NetworkProjectionUnavailable
     */
    public function enroll(
        NetworkAccessAssignment $assignment,
        string $secret,
        string $actorType = 'user',
        ?int $actorId = null,
    ): void {
        if (config('network.driver') !== 'radius') {
            throw new NetworkProjectionUnavailable('NETWORK_DRIVER bukan radius; enrollment kredensial ditolak.');
        }

        if (! (bool) config('network.radius.manage_credentials', false)) {
            throw new NetworkProjectionUnavailable('RADIUS_MANAGE_CREDENTIALS belum diaktifkan.');
        }

        $username = trim((string) $assignment->pppoe_username);
        $minLength = max(8, (int) config('network.radius.credential_min_length', 10));

        if ($username === '') {
            throw new NetworkProjectionUnavailable('Assignment tidak punya username PPPoE.');
        }

        if (strlen($secret) < $minLength) {
            throw new NetworkProjectionUnavailable('Password minimal '.$minLength.' karakter.');
        }

        if (trim($secret) !== $secret) {
            throw new NetworkProjectionUnavailable('Password tidak boleh diawali/diakhiri spasi.');
        }

        $connection = $this->connection();
        $attribute = (string) config('network.radius.credential_attribute', 'Cleartext-Password');

        $connection->table($this->table('check'))->updateOrInsert(
            ['username' => $username, 'attribute' => $attribute],
            ['op' => ':=', 'value' => $secret],
        );

        $assignment->credential_reference = 'radcheck:'.$username;
        $assignment->save();

        NetworkPolicyAudit::query()->create([
            'actor_id' => $actorId,
            'actor_type' => $actorType,
            'entity_type' => 'network_access_assignment',
            'entity_id' => (int) $assignment->getKey(),
            'action' => 'credential.enrolled',
            'new_policy_version' => (int) $assignment->policy_version,
            'result' => 'applied',
            'reason' => 'credential_reference='.$assignment->credential_reference,
        ]);
    }

    private function table(string $key): string
    {
        return (string) config("network.radius.tables.{$key}", $key);
    }

    private function connection(): ConnectionInterface
    {
        $name = config('network.radius.connection');

        if (blank($name)) {
            throw new NetworkProjectionUnavailable('RADIUS_DB_CONNECTION belum dikonfigurasi.');
        }

        try {
            return DB::connection((string) $name);
        } catch (Throwable $exception) {
            throw new NetworkProjectionUnavailable('Koneksi database RADIUS tidak tersedia.', 0, $exception);
        }
    }
}
