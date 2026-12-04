<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Contracts;

use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Rendering\Color;
use Ruvelo\SocialCards\Text\TextBlock;
use Ruvelo\SocialCards\Text\TextStyle;

/**
 * What a template draws on: a 1200×630 image, the same whichever driver
 * (GD or Imagick) is underneath. Coordinates are pixels from the top left.
 */
interface Canvas
{
    public function width(): int;

    public function height(): int;

    /** Paint the whole card one colour. */
    public function fill(Color|string $color): void;

    /** A filled rectangle, with rounded corners when `$radius` > 0. */
    public function rectangle(int $x, int $y, int $width, int $height, Color|string $color, int $radius = 0): void;

    /**
     * A filled rectangle shading from one colour to another.
     *
     * @param  'horizontal'|'vertical'|'diagonal'  $direction  left to right, top to bottom, or top left to bottom right
     */
    public function gradient(int $x, int $y, int $width, int $height, Color|string $from, Color|string $to, string $direction = 'vertical', int $radius = 0): void;

    /**
     * Draw an image into a box.
     *
     * @param  'cover'|'contain'  $fit  `cover` fills the box and crops; `contain` fits inside it
     */
    public function image(Image $image, int $x, int $y, int $width, int $height, string $fit = 'cover', int $radius = 0): void;

    /**
     * Wrap and size text to a width without drawing it, to find its height
     * before placing it.
     *
     * @param  TextStyle|array<string, mixed>  $style
     */
    public function layout(string $text, int $width, TextStyle|array $style): TextBlock;

    /** Draw laid-out text with its top left corner at x, y. */
    public function draw(TextBlock $block, int $x, int $y): void;

    /**
     * Lay out and draw text in one go; returns the block, so `$y +
     * $block->height()` is where the next thing goes.
     *
     * @param  TextStyle|array<string, mixed>  $style
     */
    public function text(string $text, int $x, int $y, int $width, TextStyle|array $style): TextBlock;

    /** The width of one line of text at a size, in pixels. */
    public function measure(string $text, float $size, string $font = 'regular'): float;
}
