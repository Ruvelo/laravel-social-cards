<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Images;

/**
 * Whether an address is on the public internet. Loopback, private,
 * link-local (cloud metadata), carrier-grade NAT, multicast and reserved
 * ranges are not, in IPv4 and IPv6, including IPv4 written as IPv6.
 */
final class IpAddress
{
    private const array BLOCKED_V4 = [
        '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16',
        '172.16.0.0/12', '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16',
        '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4',
    ];

    private const array BLOCKED_V6 = [
        '::/128', '::1/128', '64:ff9b::/96', '100::/64', '2001::/23', '2001:db8::/32',
        'fc00::/7', 'fe80::/10', 'fec0::/10', 'ff00::/8',
    ];

    public static function isPublic(string $address): bool
    {
        $address = trim($address, '[]');
        $packed = @inet_pton($address);

        if ($packed === false) {
            return false;
        }

        if (strlen($packed) === 16) {
            // ::ffff:a.b.c.d and ::a.b.c.d reach the IPv4 address.
            if (str_starts_with($packed, str_repeat("\0", 10)."\xff\xff") || str_starts_with($packed, str_repeat("\0", 12))) {
                $v4 = inet_ntop(substr($packed, 12));

                return $v4 !== false && self::isPublic($v4);
            }

            return ! self::inAny($packed, self::BLOCKED_V6);
        }

        return ! self::inAny($packed, self::BLOCKED_V4);
    }

    /** @param  list<string>  $ranges */
    private static function inAny(string $packed, array $ranges): bool
    {
        foreach ($ranges as $range) {
            [$network, $bits] = explode('/', $range);
            $net = inet_pton($network);

            if ($net === false || strlen($net) !== strlen($packed)) {
                continue;
            }

            $bytes = intdiv((int) $bits, 8);
            $rest = (int) $bits % 8;

            if (substr($packed, 0, $bytes) !== substr($net, 0, $bytes)) {
                continue;
            }

            if ($rest === 0) {
                return true;
            }

            $mask = (0xFF << (8 - $rest)) & 0xFF;

            if ((ord($packed[$bytes]) & $mask) === (ord($net[$bytes]) & $mask)) {
                return true;
            }
        }

        return false;
    }
}
