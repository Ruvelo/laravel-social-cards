<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Fixtures;

use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Contracts\Canvas;
use Ruvelo\SocialCards\Contracts\Template;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Theme;

/** Paints the card the colour in its `color` data, and writes the title. */
class SolidTemplate implements Template
{
    public static string $version = '1';

    public function version(): string
    {
        return self::$version;
    }

    public function draw(Canvas $canvas, Card $card, Theme $theme, ?Image $image): void
    {
        $canvas->fill((string) $card->get('color', '#ff0000'));
        $canvas->text($card->title, 40, 40, $canvas->width() - 80, ['font' => 'bold', 'size' => 48, 'color' => '#ffffff']);
    }
}
