<?php

namespace App\Domain\Accounting\Services;

use App\Domain\Network\Models\NasDevice;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Incrementally feeds FreeRADIUS `radacct` rows into the AccountingIngestor.
 *
 * The ingestor already dedupes samples by content hash, so re-reading a row is
 * harmless; the cursor only avoids re-reading history on every run. Two modes:
 *
 *  - normal: continue from the stored cursor (`RadAcctId`), a bounded batch,
 *    stopping at the first row that fails so it is retried, not skipped;
 *  - --bootstrap: start from the current maximum id, so a fresh install does not
 *    import years of history on its first tick.
 *
 * Rows whose NASIPAddress is not a registered, accounting-enabled KiyNet NAS
 * are counted as unattributed, never attached to a guessed device.
 *
 * The cursor is crash-safe: it only advances over a row after that row has
 * either been ingested (or recognised as a duplicate) or been deliberately
 * skipped (unknown/disabled NAS, no session id). If a row throws, the loop
 * stops *before* the cursor and the failure is reported, so the next run
 * re-reads that row instead of silently dropping its accounting forever.
 * Retrying is safe because sample writes are deduplicated by content hash.
 */
final class RadacctIngestService
{
    public const CURSOR_KEY = 'network:accounting:radacct-cursor';

    public function __construct(
        private readonly RadacctReader $reader,
        private readonly AccountingIngestor $ingestor,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function run(int $limit = 500, bool $bootstrap = false, ?int $afterCursor = null): array
    {
        $limit = max(1, min($limit, 1000));

        $startCursor = $afterCursor
            ?? ($bootstrap ? $this->reader->latestCursor() : $this->cursor());

        if ($bootstrap && $afterCursor === null) {
            $this->storeCursor($startCursor);

            return [
                'cursor_before' => $startCursor,
                'cursor_after' => $startCursor,
                'rows' => 0,
                'ingested' => 0,
                'duplicate' => 0,
                'skipped_no_session' => 0,
                'unattributed_nas' => 0,
                'failed' => 0,
                'bootstrapped' => true,
            ];
        }

        $nasByAddress = $this->nasByAddress();
        $page = $this->reader->fetch($startCursor, $limit);

        $counts = [
            'rows' => count($page['rows']),
            'ingested' => 0,
            'duplicate' => 0,
            'skipped_no_session' => 0,
            'unattributed_nas' => 0,
            'failed' => 0,
        ];

        $completedCursor = $startCursor;

        foreach ($page['rows'] as $row) {
            try {
                $nas = $this->reader->resolveNas($row, $nasByAddress);

                if ($nas === null || $nas->accounting_enabled === false) {
                    $counts['unattributed_nas']++;
                    $completedCursor = (int) $row['RadAcctId'];

                    continue;
                }

                $event = $this->reader->toEvent($row, $nas);

                if ($event === null) {
                    $counts['skipped_no_session']++;
                    $completedCursor = (int) $row['RadAcctId'];

                    continue;
                }

                $result = $this->ingestor->ingest($event);
                $counts[$result->duplicate ? 'duplicate' : 'ingested']++;
                $completedCursor = (int) $row['RadAcctId'];
            } catch (\Throwable) {
                // Leave this row at the cursor so next scheduled run retries it.
                $counts['failed']++;

                break;
            }
        }

        $this->storeCursor($completedCursor);

        return [
            'cursor_before' => $startCursor,
            'cursor_after' => $completedCursor,
            ...$counts,
            'bootstrapped' => false,
        ];
    }

    public function cursor(): int
    {
        return (int) Cache::get(self::CURSOR_KEY, 0);
    }

    private function storeCursor(int $cursor): void
    {
        Cache::forever(self::CURSOR_KEY, $cursor);
    }

    /**
     * @return array<string, NasDevice> keyed by management address
     */
    private function nasByAddress(): array
    {
        $map = [];

        foreach (NasDevice::query()->get() as $nas) {
            $address = trim((string) $nas->management_ip);

            if ($address === '') {
                continue;
            }

            $map[$address] = $nas;
        }

        return $map;
    }
}
