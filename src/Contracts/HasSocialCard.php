<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Contracts;

use Ruvelo\SocialCards\Card;

/**
 * Something that describes its own card, usually a model: pass it to
 * `<x-social-cards::meta :for="$post" />`. The GeneratesSocialCard trait
 * adds pre-generation on save.
 */
interface HasSocialCard
{
    public function toSocialCard(): Card;
}
