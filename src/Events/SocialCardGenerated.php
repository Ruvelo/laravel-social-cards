<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\SocialCards\Card;

/**
 * A card was drawn and stored: on its first request, by pre-generation, or
 * by SocialCards::generate().
 */
class SocialCardGenerated
{
    use Dispatchable;

    public function __construct(
        public readonly Card $card,
        public readonly string $disk,
        public readonly string $path,
    ) {}
}
