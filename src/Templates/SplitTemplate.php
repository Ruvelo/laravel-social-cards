<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Templates;

use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Contracts\Canvas;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Rendering\Color;
use Ruvelo\SocialCards\Theme;

/**
 * `split`: text on the left, and on the right either the card's image or
 * your logo on the accent gradient.
 */
class SplitTemplate extends BaseTemplate
{
    public function version(): string
    {
        return '1';
    }

    public function draw(Canvas $canvas, Card $card, Theme $theme, ?Image $image): void
    {
        $pad = 64;
        $panel = 460;
        $left = $canvas->width() - $panel;
        $width = $left - 2 * $pad;

        $canvas->fill($theme->background());
        $this->panel($canvas, $theme, $image, $left, $panel);

        $y = $pad;

        if ($theme->siteName !== null) {
            $name = $canvas->text($theme->siteName, $pad, $y, $width, ['font' => 'bold', 'size' => 28, 'max_lines' => 1, 'line_height' => 1.25, 'color' => $theme->accent()]);
            $y += $name->height();
        }

        $top = $y + 36;
        $bottom = $canvas->height() - $pad - ($theme->domain !== null ? 56 : 0);

        [$title, $description, $height] = $this->stack(
            $canvas, $card->title, $card->description, $width, $bottom - $top,
            ['font' => 'bold', 'size' => 64, 'min_size' => 38, 'max_lines' => 5, 'line_height' => 1.12, 'color' => $theme->text()],
            ['size' => 28, 'min_size' => 24, 'max_lines' => 3, 'line_height' => 1.4, 'color' => $theme->muted()],
            20,
        );

        $y = $top + (int) max(0, ($bottom - $top - $height) / 2);
        $canvas->draw($title, $pad, $y);

        if ($description !== null) {
            $canvas->draw($description, $pad, $y + $title->height() + 20);
        }

        if ($theme->domain !== null) {
            $canvas->text($theme->domain, $pad, $canvas->height() - $pad - 34, $width, ['size' => 26, 'max_lines' => 1, 'line_height' => 1.3, 'color' => $theme->muted()]);
        }
    }

    private function panel(Canvas $canvas, Theme $theme, ?Image $image, int $x, int $width): void
    {
        $height = $canvas->height();

        if ($image !== null) {
            $canvas->image($image, $x, 0, $width, $height, 'cover');

            return;
        }

        $canvas->gradient($x, 0, $width, $height, $theme->accent(), $theme->accentAlt(), 'diagonal');
        $logo = $theme->logo();

        if ($logo !== null) {
            // On a white tile, so dark and transparent logos both show.
            $tile = 260;
            $tx = $x + intdiv($width - $tile, 2);
            $ty = intdiv($height - $tile, 2);
            $canvas->rectangle($tx, $ty, $tile, $tile, '#ffffff', 40);
            $canvas->image($logo, $tx + 40, $ty + 40, $tile - 80, $tile - 80, 'contain');

            return;
        }

        $initial = $canvas->layout($theme->initial(), $width, ['font' => 'bold', 'size' => 220, 'max_lines' => 1, 'line_height' => 1, 'color' => Color::parse('#ffffff'), 'align' => 'center']);
        $canvas->draw($initial, $x, intdiv($height - $initial->height(), 2));
    }
}
