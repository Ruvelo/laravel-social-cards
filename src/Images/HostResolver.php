<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Images;

/**
 * Looks up a host's addresses before an image is fetched, so the loader can
 * refuse private ones and connect to exactly the address it checked.
 * Bound in the container: swap it in tests.
 */
class HostResolver
{
    /** @return list<string> */
    public function resolve(string $host): array
    {
        $addresses = gethostbynamel($host) ?: [];

        if ($addresses === []) {
            $records = @dns_get_record($host, DNS_AAAA) ?: [];

            foreach ($records as $record) {
                if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                    $addresses[] = $record['ipv6'];
                }
            }
        }

        return array_values(array_unique($addresses));
    }
}
