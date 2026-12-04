<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Templates;

use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Contracts\Canvas;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Theme;

/**
 * `simple`: the title large on a plain background, with your logo or site
 * name above, the description below and your domain at the foot. A thin
 * accent stripe runs across the top.
 */
class SimpleTemplate extends BaseTemplate
{
    public function version(): string
    {
        return '1';
    }

    public function draw(Canvas $canvas, Card $card, Theme $theme, ?Image $image): void
    {
        $pad = 72;
        $width = $canvas->width() - 2 * $pad;

        $canvas->fill($theme->background());
        $canvas->gradient(0, 0, $canvas->width(), 10, $theme->accent(), $theme->accentAlt(), 'horizontal');

        $top = $pad + $this->brand($canvas, $theme, $pad, $pad, $theme->text()) + 40;
        $bottom = $canvas->height() - $pad - ($theme->domain !== null ? 64 : 0);

        [$title, $description, $height] = $this->stack(
            $canvas, $card->title, $card->description, $width, $bottom - $top,
            ['font' => 'bold', 'size' => 76, 'min_size' => 44, 'max_lines' => 4, 'line_height' => 1.12, 'color' => $theme->text()],
            ['size' => 32, 'min_size' => 26, 'max_lines' => 2, 'line_height' => 1.4, 'color' => $theme->muted()],
        );

        // Centre the text in the space between the brand and the foot.
        $y = $top + (int) max(0, ($bottom - $top - $height) / 2);
        $canvas->draw($title, $pad, $y);

        if ($description !== null) {
            $canvas->draw($description, $pad, $y + $title->height() + 24);
        }

        if ($theme->domain !== null) {
            $canvas->rectangle($pad, $canvas->height() - $pad - 22, 12, 12, $theme->accent(), 6);
            $canvas->text($theme->domain, $pad + 28, $canvas->height() - $pad - 34, $width - 28, ['font' => 'bold', 'size' => 28, 'max_lines' => 1, 'line_height' => 1.25, 'color' => $theme->accent()]);
        }
    }
}
