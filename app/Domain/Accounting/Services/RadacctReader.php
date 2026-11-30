<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Accounting\Dto\AccountingEvent;
use App\Domain\Network\Models\NasDevice;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Reads FreeRADIUS `radacct` rows and turns them into normalized events.
 *
 * docs/01-SRS §5.7 and docs/02-ARCHITECTURE keep `radacct` owned by FreeRADIUS:
 * "Laravel may read accounting through read-only views/role or ingest
 * normalized events". This class is the read-only half of that contract. It
 * issues SELECTs only — never INSERT/UPDATE/DELETE — against a dedicated
 * connection, so a bug here cannot corrupt the RADIUS store.
 *
 * Two details of the stock FreeRADIUS schema shape the mapping:
 *
 *  - `radacct` has no `AcctStatusType` column. The status lives in the packet,
 *    not the table: `AcctStopTime IS NULL` means the session is still open, a
 *    value means it closed. A row is therefore emitted as interim (still open)
 *    or stop (closed), never as start — a start is simply the first row of a
 *    session and carries no extra information once we have the row itself.
 *  - `AcctUpdateTime` is when the row last changed; `AcctStartTime` is the
 *    session start. Samples are ordered by `RadAcctId`, which is monotonic and
 *    incremented on every write, so a incremental cursor on it never misses a
 *    row that an UPDATE touched.
 *
 * The row's own `AcctSessionTime` may be NULL on an open session; that is
 * passed through as null, never estimated here.
 */
final class RadacctReader
{
    /** Canonical spelling of every column the reader selects, keyed by lowercase. */
    private const COLUMNS = [
        'radacctid' => 'RadAcctId',
        'acctsessionid' => 'AcctSessionId',
        'acctuniqueid' => 'AcctUniqueId',
        'username' => 'UserName',
        'nasipaddress' => 'NASIPAddress',
        'acctstarttime' => 'AcctStartTime',
        'acctupdatetime' => 'AcctUpdateTime',
        'acctstoptime' => 'AcctStopTime',
        'acctsessiontime' => 'AcctSessionTime',
        'acctinputoctets' => 'AcctInputOctets',
        'acctoutputoctets' => 'AcctOutputOctets',
        'acctterminatecause' => 'AcctTerminateCause',
        'framedipaddress' => 'FramedIPAddress',
    ];

    /** FreeRADIUS writes NASIPAddress as inet; some installs use text. */
    public function __construct(
        private readonly ?string $connectionName = null,
    ) {
    }

    public function connectionName(): string
    {
        $name = $this->connectionName ?? (string) config('network.radius.accounting_connection', '');

        if ($name === '' || ! is_array(config("database.connections.{$name}"))) {
            throw new RuntimeException('RADIUS_ACCOUNTING_DB_CONNECTION belum dikonfigurasi.');
        }

        return $name;
    }

    private function connection(): ConnectionInterface
    {
        return DB::connection($this->connectionName());
    }

    /**
     * Reads accounting rows after the cursor, oldest first.
     *
     * @return array{rows: list<array<string, mixed>>, nextCursor: int}
     */
    public function fetch(int $afterCursor, int $limit): array
    {
        $limit = max(1, min($limit, 1000));
        $table = $this->table();
        $connection = $this->connection();

        $rows = $connection->select(
            "select RadAcctId, AcctSessionId, AcctUniqueId, UserName, NASIPAddress, "
            ."AcctStartTime, AcctUpdateTime, AcctStopTime, AcctSessionTime, "
            ."AcctInputOctets, AcctOutputOctets, AcctTerminateCause, FramedIPAddress "
            ."from {$table} where RadAcctId > ? order by RadAcctId asc limit {$limit}",
            [$afterCursor]
        );

        // PostgreSQL folds unquoted identifiers to lower case, so a SELECT on the
        // stock schema returns `radacctid`, `username`, ... and not the CamelCase
        // names used below. Re-key every row to its canonical name here, once, so
        // neither the cursor nor the mapping can silently miss a column. SQLite
        // keeps the written case, which is why unit tests alone never caught it.
        $rows = array_map(fn (object $row) => array_combine(
            array_map([$this, 'canonicalColumn'], array_keys((array) $row)),
            array_values((array) $row)
        ), $rows);

        $nextCursor = $rows === []
            ? $afterCursor
            : (int) max(array_column($rows, 'RadAcctId'));

        return ['rows' => array_values($rows), 'nextCursor' => $nextCursor];
    }

    /**
     * Highest `RadAcctId` currently present, so the first run can start near the
     * present instead of scanning the whole history.
     */
    public function latestCursor(): int
    {
        $value = $this->connection()->selectOne("select max(RadAcctId) as max_id from {$this->table()}");

        return (int) ($value->max_id ?? 0);
    }

    /**
     * Maps one `radacct` row onto the ingestor's normalized event.
     *
     * Returns null when the row cannot be attributed to a known NAS or lacks the
     * session id the ingestor requires: those are skipped and counted, never
     * guessed.
     */
    public function toEvent(array $row, NasDevice $nas): ?AccountingEvent
    {
        $sessionId = trim((string) ($row['AcctSessionId'] ?? ''));

        if ($sessionId === '') {
            return null;
        }

        $stopAt = $row['AcctStopTime'] ?? null;
        $eventTimestamp = $row['AcctUpdateTime'] ?? null;

        $sampledAt = $this->timestamp($eventTimestamp)
            ?? $this->timestamp($row['AcctStartTime'] ?? null)
            ?? CarbonImmutable::now('UTC');

        $attributes = [
            'Acct-Status-Type' => $stopAt === null ? 'Interim-Update' : 'Stop',
            'Acct-Session-Id' => $sessionId,
            'Acct-Unique-Session-Id' => $row['AcctUniqueId'] ?? null,
            'User-Name' => (string) ($row['UserName'] ?? ''),
            'Event-Timestamp' => $sampledAt->getTimestamp(),
            'Acct-Start-Time' => $this->timestamp($row['AcctStartTime'] ?? null)?->getTimestamp(),
            'Acct-Input-Octets' => (int) ($row['AcctInputOctets'] ?? 0),
            'Acct-Output-Octets' => (int) ($row['AcctOutputOctets'] ?? 0),
            // The stock schema has no Gigawords column: FreeRADIUS folds the
            // 64-bit value into AcctInputOctets when it writes, so the high bits
            // arrive already combined. Treating them as 32-bit would wrap the
            // counter at 4 GiB and corrupt every delta.
            'Framed-IP-Address' => $row['FramedIPAddress'] ?? null,
            'Acct-Terminate-Cause' => $row['AcctTerminateCause'] ?? null,
        ];

        if ($row['AcctSessionTime'] !== null) {
            $attributes['Acct-Session-Time'] = (int) $row['AcctSessionTime'];
        }

        $event = AccountingEvent::fromRadiusAttributes(
            (int) $nas->getKey(),
            (string) $nas->code,
            $attributes
        );

        return new AccountingEvent(
            nasDeviceId: $event->nasDeviceId,
            nasCode: $event->nasCode,
            eventType: $event->eventType,
            sessionId: $event->sessionId,
            uniqueId: $event->uniqueId,
            username: $event->username,
            sampledAt: $event->sampledAt,
            startAt: $event->startAt,
            inputOctets: $event->inputOctets,
            outputOctets: $event->outputOctets,
            inputGigawords: $event->inputGigawords,
            outputGigawords: $event->outputGigawords,
            sessionSeconds: $event->sessionSeconds,
            framedIp: $event->framedIp,
            terminateCause: $event->terminateCause,
            sourceEventId: (string) ($row['RadAcctId'] ?? '') ?: null,
            rawRecordReference: 'radacct:'.(string) ($row['RadAcctId'] ?? ''),
        );
    }

    /**
     * Resolves which NAS a row belongs to via its packet-source address.
     *
     * `NASIPAddress` is the address FreeRADIUS received the packet from — the
     * same value registered as `management_ip` — so this is the authoritative
     * link between a FreeRADIUS row and a KiyNet NAS.
     */
    public function resolveNas(array $row, array $nasByAddress): ?NasDevice
    {
        $address = trim((string) ($row['NASIPAddress'] ?? ''));

        if ($address === '') {
            return null;
        }

        // Postgres inet columns are returned as "10.1.2.3" but may carry a prefix.
        if (str_contains($address, '/')) {
            [$address] = explode('/', $address, 2);
        }

        return $nasByAddress[$address] ?? null;
    }

    /**
     * `AcctUniqueId` / `radacctid` / `ACCTUNIQUEID` all map to the schema's own
     * spelling, so the mapping below never depends on the driver's case rules.
     */
    private function canonicalColumn(string|int $key): string
    {
        $lower = strtolower((string) $key);

        return self::COLUMNS[$lower] ?? (string) $key;
    }

    private function table(): string
    {
        $table = (string) config('network.radius.tables.accounting', 'radacct');

        // The table name comes from our own config, never from input; this guard
        // keeps it a plain identifier in case config is ever edited carelessly.
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $table) !== 1) {
            throw new RuntimeException("Nama tabel accounting tidak valid: {$table}");
        }

        return $table;
    }

    private function timestamp(mixed $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $value)->utc();
    }
}
