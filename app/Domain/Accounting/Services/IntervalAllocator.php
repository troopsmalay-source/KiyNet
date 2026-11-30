<?php

namespace App\Domain\Accounting\Services;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * SPARSE SAMPLES: an accounting sample only proves that `delta` bytes were
 * transferred between the previous sample and this one. When that interval
 * crosses a day boundary the exact split is unknown, so it is distributed
 * proportionally to the seconds spent in each day of the configured usage
 * timezone (deterministic, reproducible, and flagged as estimated by the
 * caller).
 *
 * The day boundary is NOT hard-coded to UTC: ISP billing days follow the
 * operator's timezone (`network.accounting.timezone`, env
 * NETWORK_USAGE_TIMEZONE, default Asia/Jakarta).
 */
final class IntervalAllocator
{
    public const DEFAULT_TIMEZONE = 'Asia/Jakarta';

    /**
     * @return array<string, array{bytes: int, seconds: int, estimated: bool}>
     */
    public static function split(CarbonImmutable $start, CarbonImmutable $end, int $bytes, ?string $timezone = null): array
    {
        $tz = $timezone ?? self::timezone();

        if ($end->lessThanOrEqualTo($start)) {
            return [$end->setTimezone($tz)->toDateString() => ['bytes' => $bytes, 'seconds' => 0, 'estimated' => true]];
        }

        $totalSeconds = (int) $start->diffInSeconds($end);

        if ($totalSeconds <= 0) {
            return [$end->setTimezone($tz)->toDateString() => ['bytes' => $bytes, 'seconds' => 0, 'estimated' => true]];
        }

        $result = [];
        $cursor = $start->utc();
        $endUtc = $end->utc();
        $allocatedBytes = 0;
        $segments = [];

        while ($cursor->lessThan($endUtc)) {
            $boundary = $cursor->setTimezone($tz)->startOfDay()->addDay()->setTimezone('UTC');
            $segmentEnd = $boundary->lessThan($endUtc) ? $boundary : $endUtc;
            $segments[] = [$cursor, $segmentEnd];
            $cursor = $segmentEnd;
        }

        $estimated = $start->setTimezone($tz)->toDateString() !== $end->setTimezone($tz)->toDateString();

        foreach ($segments as $index => [$segmentStart, $segmentEnd]) {
            $seconds = (int) $segmentStart->diffInSeconds($segmentEnd);
            $isLast = $index === array_key_last($segments);

            $segmentBytes = $isLast
                ? $bytes - $allocatedBytes
                : intdiv($bytes * $seconds, $totalSeconds);

            $date = $segmentStart->setTimezone($tz)->toDateString();
            $existing = $result[$date] ?? ['bytes' => 0, 'seconds' => 0, 'estimated' => $estimated];
            $result[$date] = [
                'bytes' => $existing['bytes'] + $segmentBytes,
                'seconds' => $existing['seconds'] + $seconds,
                'estimated' => $estimated,
            ];

            $allocatedBytes += $segmentBytes;
        }

        return $result;
    }

    /**
     * Usage timezone used for daily buckets. Falls back to the documented
     * default when configuration is unavailable (pure unit tests).
     */
    public static function timezone(): string
    {
        try {
            $configured = config('network.accounting.timezone');
        } catch (Throwable) {
            $configured = null;
        }

        return is_string($configured) && $configured !== '' ? $configured : self::DEFAULT_TIMEZONE;
    }
}
