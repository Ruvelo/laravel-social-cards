<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Rendering;

use GdImage;
use Ruvelo\SocialCards\Exceptions\InvalidImage;
use Ruvelo\SocialCards\Exceptions\RenderingFailed;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Text\Font;
use Ruvelo\SocialCards\Text\FontStack;

/**
 * The GD driver: bundled with PHP, nothing else to install.
 *
 * GD has no anti-aliased rounded shapes, so rounded corners are drawn on a
 * separate layer whose corner pixels get their coverage as opacity, then
 * blended onto the card.
 */
final class GdCanvas extends AbstractCanvas
{
    /** GD sizes text in points at 96 dpi; the API works in pixels. */
    private const float POINTS_PER_PIXEL = 0.75;

    private GdImage $image;

    /** @param  array<string, FontStack>  $fonts */
    public function __construct(int $width, int $height, array $fonts)
    {
        parent::__construct($width, $height, $fonts);

        $image = imagecreatetruecolor(max(1, $width), max(1, $height));

        if ($image === false) {
            throw new RenderingFailed('GD could not create the image.');
        }

        imagealphablending($image, true);
        $this->image = $image;
    }

    public function fill(Color|string $color): void
    {
        imagefilledrectangle($this->image, 0, 0, $this->width - 1, $this->height - 1, $this->allocate($this->image, Color::parse($color)));
    }

    public function rectangle(int $x, int $y, int $width, int $height, Color|string $color, int $radius = 0): void
    {
        if ($width < 1 || $height < 1) {
            return;
        }

        $color = Color::parse($color);

        if ($radius <= 0) {
            imagefilledrectangle($this->image, $x, $y, $x + $width - 1, $y + $height - 1, $this->allocate($this->image, $color));

            return;
        }

        $this->onLayer($x, $y, $width, $height, $radius, function (GdImage $layer) use ($width, $height, $color): void {
            imagefilledrectangle($layer, 0, 0, $width - 1, $height - 1, $this->allocate($layer, $color));
        });
    }

    public function gradient(int $x, int $y, int $width, int $height, Color|string $from, Color|string $to, string $direction = 'vertical', int $radius = 0): void
    {
        if ($width < 1 || $height < 1) {
            return;
        }

        $from = Color::parse($from);
        $to = Color::parse($to);

        $this->onLayer($x, $y, $width, $height, $radius, function (GdImage $layer) use ($width, $height, $from, $to, $direction): void {
            // Each line is one colour and no two lines share a pixel, so
            // translucent gradients don't double up.
            if ($direction === 'horizontal') {
                for ($i = 0; $i < $width; $i++) {
                    imageline($layer, $i, 0, $i, $height - 1, $this->allocate($layer, $from->mix($to, $width > 1 ? $i / ($width - 1) : 0)));
                }
            } elseif ($direction === 'diagonal') {
                $steps = $width + $height - 2;

                for ($i = 0; $i <= $steps; $i++) {
                    imageline($layer, $i, 0, $i - ($height - 1), $height - 1, $this->allocate($layer, $from->mix($to, $steps > 0 ? $i / $steps : 0)));
                }
            } else {
                for ($i = 0; $i < $height; $i++) {
                    imageline($layer, 0, $i, $width - 1, $i, $this->allocate($layer, $from->mix($to, $height > 1 ? $i / ($height - 1) : 0)));
                }
            }
        });
    }

    public function image(Image $image, int $x, int $y, int $width, int $height, string $fit = 'cover', int $radius = 0): void
    {
        if ($width < 1 || $height < 1) {
            return;
        }

        $source = @imagecreatefromstring($image->bytes);

        if ($source === false) {
            throw new InvalidImage('GD could not read the image.');
        }

        $box = Fit::box($image->width, $image->height, $width, $height, $fit);

        $this->onLayer($x + $box['x'], $y + $box['y'], $box['width'], $box['height'], $radius, function (GdImage $layer) use ($source, $box): void {
            imagecopyresampled($layer, $source, 0, 0, $box['sourceX'], $box['sourceY'], $box['width'], $box['height'], $box['sourceWidth'], $box['sourceHeight']);
        });
    }

    public function png(): string
    {
        ob_start();
        imagepng($this->image, null, 6);

        return (string) ob_get_clean();
    }

    protected function measureRun(string $text, Font $font, float $size): float
    {
        $box = imagettfbbox($size * self::POINTS_PER_PIXEL, 0, $font->path, $text);

        if ($box === false) {
            throw new RenderingFailed("GD could not measure text with {$font->path}.");
        }

        return (float) ($box[2] - $box[0]);
    }

    protected function drawRun(string $text, Font $font, float $size, float $x, float $baseline, Color $color): void
    {
        imagettftext($this->image, $size * self::POINTS_PER_PIXEL, 0, (int) round($x), (int) round($baseline), $this->allocate($this->image, $color), $font->path, $text);
    }

    /**
     * Draw on a transparent layer the size of the shape, round its corners,
     * and blend it onto the card.
     *
     * @param  callable(GdImage): void  $paint
     */
    private function onLayer(int $x, int $y, int $width, int $height, int $radius, callable $paint): void
    {
        $layer = imagecreatetruecolor(max(1, $width), max(1, $height));

        if ($layer === false) {
            throw new RenderingFailed('GD could not create a layer.');
        }

        imagealphablending($layer, false);
        imagesavealpha($layer, true);
        imagefilledrectangle($layer, 0, 0, $width - 1, $height - 1, (int) imagecolorallocatealpha($layer, 0, 0, 0, 127));
        imagealphablending($layer, true);

        $paint($layer);

        if ($radius > 0) {
            $this->roundCorners($layer, $width, $height, min($radius, intdiv(min($width, $height), 2)));
        }

        imagecopy($this->image, $layer, $x, $y, 0, 0, $width, $height);
    }

    private function roundCorners(GdImage $layer, int $width, int $height, int $radius): void
    {
        imagealphablending($layer, false);

        for ($dy = 0; $dy < $radius; $dy++) {
            for ($dx = 0; $dx < $radius; $dx++) {
                // How much of this corner pixel lies inside the arc.
                $distance = sqrt(($radius - $dx - 0.5) ** 2 + ($radius - $dy - 0.5) ** 2);
                $coverage = max(0.0, min(1.0, $radius - $distance + 0.5));

                if ($coverage >= 1.0) {
                    continue;
                }

                foreach ([[$dx, $dy], [$width - 1 - $dx, $dy], [$dx, $height - 1 - $dy], [$width - 1 - $dx, $height - 1 - $dy]] as [$px, $py]) {
                    $rgba = imagecolorat($layer, $px, $py);

                    if ($rgba === false) {
                        continue;
                    }

                    $opacity = (1 - (($rgba >> 24) & 0x7F) / 127) * $coverage;
                    $alpha = max(0, min(127, (int) round(127 - $opacity * 127)));
                    imagesetpixel($layer, $px, $py, ($alpha << 24) | ($rgba & 0xFFFFFF));
                }
            }
        }

        imagealphablending($layer, true);
    }

    private function allocate(GdImage $image, Color $color): int
    {
        $alpha = max(0, min(127, (int) round(127 - $color->alpha * 127)));

        return (int) imagecolorallocatealpha($image, $color->red, $color->green, $color->blue, $alpha);
    }
}
