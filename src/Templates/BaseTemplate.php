<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Templates;

use Ruvelo\SocialCards\Contracts\Canvas;
use Ruvelo\SocialCards\Contracts\Template;
use Ruvelo\SocialCards\Rendering\Color;
use Ruvelo\SocialCards\Text\TextBlock;
use Ruvelo\SocialCards\Theme;

/**
 * Pieces the built-in templates share. Extend it for your own templates if
 * they help; nothing requires it.
 */
abstract class BaseTemplate implements Template
{
    /**
     * The logo, or a gradient square with the site's initial, then the site
     * name beside it. Returns the height used.
     */
    protected function brand(Canvas $canvas, Theme $theme, int $x, int $y, Color $text, int $size = 56): int
    {
        $logo = $theme->logo();
        $nameX = $x;

        if ($logo !== null) {
            // A wide logo is the brand on its own: no name beside it.
            $wide = $logo->width / max(1, $logo->height) > 1.6;
            $width = $wide ? min(320, (int) round($size * $logo->width / max(1, $logo->height))) : $size;
            $canvas->image($logo, $x, $y, $width, $size, 'contain');

            if ($wide) {
                return $size;
            }

            $nameX = $x + $width + 20;
        } elseif ($theme->siteName !== null) {
            $this->mark($canvas, $theme, $x, $y, $size);
            $nameX = $x + $size + 20;
        }

        if ($theme->siteName !== null) {
            $name = $canvas->layout($theme->siteName, $canvas->width() - $nameX - 72, ['font' => 'bold', 'size' => 30, 'min_size' => 24, 'max_lines' => 1, 'color' => $text, 'line_height' => 1.2]);
            $canvas->draw($name, $nameX, $y + (int) round(($size - $name->height()) / 2));
        }

        return $size;
    }

    /** A rounded gradient square holding the site's initial. */
    protected function mark(Canvas $canvas, Theme $theme, int $x, int $y, int $size): void
    {
        $canvas->gradient($x, $y, $size, $size, $theme->accent(), $theme->accentAlt(), 'diagonal', (int) round($size / 4));
        $initial = $canvas->layout($theme->initial(), $size, ['font' => 'bold', 'size' => round($size * 0.56), 'max_lines' => 1, 'color' => '#ffffff', 'line_height' => 1, 'align' => 'center']);
        $canvas->draw($initial, $x, $y + (int) round(($size - $initial->height()) / 2));
    }

    /**
     * Lay out a title and description to fit a height, shrinking the title
     * first and dropping the description if there's no room for it.
     *
     * @param  array<string, mixed>  $titleStyle
     * @param  array<string, mixed>  $descriptionStyle
     * @return array{0: TextBlock, 1: TextBlock|null, 2: int} the title, description and total height
     */
    protected function stack(Canvas $canvas, string $title, ?string $description, int $width, int $height, array $titleStyle, array $descriptionStyle, int $gap = 24): array
    {
        $descriptionBlock = null;
        $descriptionHeight = 0;

        if ($description !== null) {
            $descriptionBlock = $canvas->layout($description, $width, $descriptionStyle);
            $descriptionHeight = $descriptionBlock->isEmpty() ? 0 : $descriptionBlock->height() + $gap;
        }

        $titleBlock = $canvas->layout($title, $width, [...$titleStyle, 'max_height' => $height - $descriptionHeight]);

        // A long title is worth more than the description: if the title had
        // to be cut, give it the whole height instead.
        if ($titleBlock->truncated && $descriptionHeight > 0) {
            $descriptionBlock = null;
            $descriptionHeight = 0;
            $titleBlock = $canvas->layout($title, $width, [...$titleStyle, 'max_height' => $height]);
        }

        if ($descriptionBlock !== null && $descriptionBlock->isEmpty()) {
            $descriptionBlock = null;
        }

        return [$titleBlock, $descriptionBlock, $titleBlock->height() + $descriptionHeight];
    }
}
