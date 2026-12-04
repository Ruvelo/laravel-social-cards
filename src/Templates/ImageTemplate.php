<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Templates;

use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Contracts\Canvas;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Rendering\Color;
use Ruvelo\SocialCards\Theme;

/**
 * `image`: the card's image fills the background under a dark overlay,
 * with the title in white at the bottom. Without an image, the accent
 * gradient takes its place.
 */
class ImageTemplate extends BaseTemplate
{
    public function version(): string
    {
        return '1';
    }

    public function draw(Canvas $canvas, Card $card, Theme $theme, ?Image $image): void
    {
        $pad = 72;
        $width = $canvas->width() - 2 * $pad;
        $white = Color::parse('#ffffff');
        $overlay = $theme->overlay();

        if ($image !== null) {
            $canvas->image($image, 0, 0, $canvas->width(), $canvas->height(), 'cover');
            // Light at the top, so the photo shows; dark at the bottom, so
            // the title reads on any photo.
            $canvas->gradient(0, 0, $canvas->width(), $canvas->height(), $overlay->withAlpha($overlay->alpha * 0.25), $overlay, 'vertical');
        } else {
            $dark = Color::parse('#11111c');
            $canvas->gradient(0, 0, $canvas->width(), $canvas->height(), $theme->accent()->mix($dark, 0.25), $theme->accentAlt()->mix($dark, 0.45), 'diagonal');
        }

        $this->brand($canvas, $theme, $pad, $pad, $white, 52);

        $top = $pad + 52 + 48;
        $bottom = $canvas->height() - $pad;

        [$title, $description, $height] = $this->stack(
            $canvas, $card->title, $card->description, $width, $bottom - $top,
            ['font' => 'bold', 'size' => 72, 'min_size' => 44, 'max_lines' => 3, 'line_height' => 1.12, 'color' => $white],
            ['size' => 30, 'min_size' => 26, 'max_lines' => 2, 'line_height' => 1.4, 'color' => $white->withAlpha(0.85)],
        );

        // Anchored to the bottom.
        $y = $bottom - $height;
        $canvas->draw($title, $pad, $y);

        if ($description !== null) {
            $canvas->draw($description, $pad, $y + $title->height() + 24);
        }
    }
}
