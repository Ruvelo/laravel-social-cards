<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Fixtures;

use Ruvelo\SocialCards\Images\HostResolver;

/** DNS answers set by the test. */
class FakeResolver extends HostResolver
{
    /** @var array<string, list<string>> */
    public array $records = [];

    public function resolve(string $host): array
    {
        return $this->records[$host] ?? [];
    }
}
