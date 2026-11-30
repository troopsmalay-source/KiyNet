<?php

namespace App\Domain\Network\Support;

use InvalidArgumentException;

/**
 * Address rules for a KiyNet RADIUS NAS.
 *
 * `management_ip` is the packet-source address FreeRADIUS matches in a
 * `client` block. Public IPs are allowed; hostnames and non-routable special
 * addresses are not.
 *
 * This class is the single place that decides what counts as usable:
 *
 *  - private and public IPv4/IPv6 are accepted;
 *  - loopback, link-local, unspecified, multicast, broadcast, and reserved addresses are rejected;
 *  - hostnames are rejected because `clients.conf` `ipaddr` needs an address.
 *
 */
final class NasAddress
{
    /**
     * Human-readable reasons shown by validation and the API.
     */
    public const MESSAGE = 'Alamat NAS harus berupa IP yang valid dan dapat dijangkau server RADIUS. '
        .'Loopback, link-local, unspecified, multicast, broadcast, rentang reserved, dan hostname tidak diterima.';

    /**
     * True when the string is a syntactically valid IP address.
     */
    public static function isIp(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * True when address is a usable NAS source IP; public IPs are permitted.
     */
    public static function isAcceptable(string $value): bool
    {
        $value = trim($value);

        if ($value === '' || ! self::isIp($value)) {
            return false;
        }

        $binary = inet_pton($value);

        if ($binary === false) {
            return false;
        }

        if (strlen($binary) === 4) {
            return self::isAcceptableIPv4($value);
        }

        return self::isAcceptableIPv6($binary);
    }

    /**
     * Throws when the address may not be stored as a NAS management address.
     *
     * @throws InvalidArgumentException
     */
    public static function assertAcceptable(string $value): void
    {
        if (! self::isAcceptable($value)) {
            throw new InvalidArgumentException(self::MESSAGE);
        }
    }

    /**
     * Normalised form for storage: trims, lowercases nothing, and canonicalises
     * IPv6 through inet_pton/ntop so two spellings of one address compare equal.
     */
    public static function normalize(string $value): string
    {
        $value = trim($value);

        if (! self::isIp($value)) {
            return $value;
        }

        $binary = @inet_pton($value);

        if ($binary === false) {
            return $value;
        }

        return (string) inet_ntop($binary);
    }

    /**
     * The client-block key: FreeRADIUS matches on the packet source address, so
     * comparison must be on the canonical address, not the operator's spelling.
     */
    public static function sameAddress(string $a, string $b): bool
    {
        if (! self::isIp($a) || ! self::isIp($b)) {
            return strcasecmp(trim($a), trim($b)) === 0;
        }

        return self::normalize($a) === self::normalize($b);
    }

    private static function isAcceptableIPv4(string $value): bool
    {
        $long = ip2long($value);

        if ($long === false) {
            return false;
        }

        // Public space passes; reject non-routable and special-purpose ranges.
        foreach ([
            ['0.0.0.0', 8], ['127.0.0.0', 8], ['169.254.0.0', 16],
            ['192.0.0.0', 24], ['192.0.2.0', 24], ['192.88.99.0', 24],
            ['198.18.0.0', 15], ['198.51.100.0', 24], ['203.0.113.0', 24],
            ['224.0.0.0', 4], ['240.0.0.0', 4],
        ] as [$network, $bits]) {
            if (self::inCidr4($long, $network, $bits)) {
                return false;
            }
        }

        return true;
    }

    private static function isAcceptableIPv6(string $binary): bool
    {
        // ::/128 unspecified, ::1/128 loopback
        if ($binary === str_repeat("\0", 16) || $binary === str_repeat("\0", 15)."\x01") {
            return false;
        }

        $first = ord($binary[0]);

        // ::ffff:a.b.c.d — judge the embedded IPv4 address instead.
        if (str_starts_with($binary, str_repeat("\0", 10)."\xff\xff")) {
            return self::isAcceptableIPv4((string) inet_ntop(substr($binary, 12, 4)));
        }

        // fc00::/7 unique-local, plus global-unicast public addresses.
        if (($first & 0xfe) === 0xfc) {
            return true;
        }

        // Only 2000::/3 global unicast is routable for this rule; reject the
        // documentation range explicitly even though it sits inside that block.
        return ($first & 0xe0) === 0x20
            && ! self::matchesPrefix($binary, inet_pton('2001:db8::'), 32);
    }

    private static function inCidr4(int $long, string $network, int $bits): bool
    {
        $mask = (~0 << (32 - $bits)) & 0xFFFFFFFF;

        return ($long & $mask) === (ip2long($network) & $mask);
    }

    private static function matchesPrefix(string $binary, string $network, int $bits): bool
    {
        $wholeBytes = intdiv($bits, 8);

        return substr($binary, 0, $wholeBytes) === substr($network, 0, $wholeBytes);
    }
}
