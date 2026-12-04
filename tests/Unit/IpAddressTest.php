<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Ruvelo\SocialCards\Images\IpAddress;

class IpAddressTest extends TestCase
{
    public function test_public_addresses(): void
    {
        foreach (['93.184.216.34', '8.8.8.8', '1.1.1.1', '2606:4700:4700::1111', '2a00:1450:4007:80e::200e'] as $address) {
            $this->assertTrue(IpAddress::isPublic($address), $address);
        }
    }

    public function test_private_and_reserved_addresses(): void
    {
        foreach ([
            '127.0.0.1', '127.1.2.3', '10.1.2.3', '172.16.0.1', '172.31.255.255', '192.168.0.1', '169.254.169.254',
            '100.64.0.1', '0.0.0.0', '224.0.0.1', '255.255.255.255', '198.18.0.1',
            '::', '::1', 'fc00::1', 'fd12:3456::1', 'fe80::1', 'ff02::1', '::ffff:127.0.0.1', '::ffff:10.0.0.1',
            '::127.0.0.1', '[::1]', 'not an ip', '',
        ] as $address) {
            $this->assertFalse(IpAddress::isPublic($address), $address);
        }

        $this->assertTrue(IpAddress::isPublic('172.32.0.1'));
        $this->assertTrue(IpAddress::isPublic('::ffff:8.8.8.8'));
    }
}
