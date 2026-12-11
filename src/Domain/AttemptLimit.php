<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * At most LIMIT wrong attempts per WINDOW seconds from one network. This isn't a lockout of the player:
 * it only slows down whoever keeps guessing, so trying all 10,000 PINs would take weeks.
 */
final class AttemptLimit
{
    public const LIMIT = 5;
    public const WINDOW = 15 * 60;

    /**
     * How long the client has to wait before its next attempt (0 = it may try now).
     *
     * @param list<int> $failureTimes Unix timestamps of recent wrong attempts
     */
    public static function waitSeconds(array $failureTimes, int $now): int
    {
        $recent = array_values(array_filter($failureTimes, static fn (int $time): bool => $time > $now - self::WINDOW));
        if (count($recent) < self::LIMIT) {
            return 0;
        }
        rsort($recent);
        // The LIMIT-th newest failure has to leave the window before another attempt is allowed.
        $blocking = $recent[self::LIMIT - 1];

        return max(1, $blocking + self::WINDOW - $now);
    }

    /**
     * The network a visitor's address belongs to: the address itself for IPv4, the /64 prefix for IPv6
     * (one IPv6 connection usually controls a whole /64, so single addresses would be too easy to rotate).
     */
    public static function network(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $ip;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            $packed = (string) inet_pton($ip);
            $prefix = substr($packed, 0, 8) . str_repeat("\0", 8);

            return (string) inet_ntop($prefix) . '/64';
        }

        return 'unknown';
    }
}
