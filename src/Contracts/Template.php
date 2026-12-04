<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Contracts;

use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Theme;

/**
 * A card design. Register yours with `SocialCards::template('name',
 * MyTemplate::class)` or in `social-cards.templates`; it's resolved from
 * the container, so it can take dependencies.
 */
interface Template
{
    /**
     * Part of every card's cache key: change it when you change how the
     * template draws, and cached cards are drawn again.
     */
    public function version(): string;

    /**
     * Draw the card.
     *
     * @param  Image|null  $image  the card's image, loaded and checked; null when it has none or it couldn't be used
     */
    public function draw(Canvas $canvas, Card $card, Theme $theme, ?Image $image): void;
}
