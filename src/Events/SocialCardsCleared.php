<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Stored cards were deleted, by `social-cards:clear` or SocialCards::clear().
 */
class SocialCardsCleared
{
    use Dispatchable;

    public function __construct(public readonly int $count) {}
}
