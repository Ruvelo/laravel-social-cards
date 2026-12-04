<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Rendering;

use Imagick;
use ImagickDraw;
use ImagickException;
use ImagickPixel;
use Ruvelo\SocialCards\Exceptions\InvalidImage;
use Ruvelo\SocialCards\Exceptions\RenderingFailed;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Text\Font;
use Ruvelo\SocialCards\Text\FontStack;

/**
 * The Imagick driver, for servers that have the extension: slightly
 * smoother shapes and resampling than GD. Same output size and layout.
 */
final class ImagickCanvas extends AbstractCanvas
{
    private Imagick $image;

    /** @var array<string, array<string, float>> */
    private array $widths = [];

    /** @param  array<string, FontStack>  $fonts */
    public function __construct(int $width, int $height, array $fonts)
    {
        parent::__construct($width, $height, $fonts);

        try {
            $this->image = new Imagick;
            $this->image->newImage($width, $height, new ImagickPixel('white'));
            $this->image->setImageFormat('png');
        } catch (ImagickException $e) {
            throw new RenderingFailed('Imagick could not create the image: '.$e->getMessage(), previous: $e);
        }
    }

    public function fill(Color|string $color): void
    {
        $this->rectangle(0, 0, $this->width, $this->height, $color);
    }

    public function rectangle(int $x, int $y, int $width, int $height, Color|string $color, int $radius = 0): void
    {
        if ($width < 1 || $height < 1) {
            return;
        }

        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel(Color::parse($color)->rgba()));
        $radius = min($radius, intdiv(min($width, $height), 2));

        if ($radius > 0) {
            $draw->roundRectangle($x, $y, $x + $width - 1, $y + $height - 1, $radius, $radius);
        } else {
            $draw->rectangle($x, $y, $x + $width - 1, $y + $height - 1);
        }

        $this->image->drawImage($draw);
    }

    public function gradient(int $x, int $y, int $width, int $height, Color|string $from, Color|string $to, string $direction = 'vertical', int $radius = 0): void
    {
        if ($width < 1 || $height < 1) {
            return;
        }

        $from = Color::parse($from);
        $to = Color::parse($to);

        $layer = new Imagick;

        if ($direction !== 'vertical') {
            $layer->setOption('gradient:angle', $direction === 'horizontal' ? '90' : '135');
        }

        $layer->newPseudoImage($width, $height, "gradient:{$from->rgba()}-{$to->rgba()}");
        $this->place($layer, $x, $y, $radius);
    }

    public function image(Image $image, int $x, int $y, int $width, int $height, string $fit = 'cover', int $radius = 0): void
    {
        if ($width < 1 || $height < 1) {
            return;
        }

        try {
            $source = new Imagick;
            $source->readImageBlob($image->bytes);
            $source->setIteratorIndex(0);
            $source->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET);
        } catch (ImagickException $e) {
            throw new InvalidImage('Imagick could not read the image: '.$e->getMessage(), previous: $e);
        }

        $box = Fit::box($image->width, $image->height, $width, $height, $fit);
        $source->cropImage($box['sourceWidth'], $box['sourceHeight'], $box['sourceX'], $box['sourceY']);
        $source->setImagePage(0, 0, 0, 0);
        $source->resizeImage($box['width'], $box['height'], Imagick::FILTER_LANCZOS, 1);

        $this->place($source, $x + $box['x'], $y + $box['y'], $radius);
    }

    public function png(): string
    {
        $this->image->setImageFormat('png');
        $this->image->stripImage();

        return $this->image->getImageBlob();
    }

    protected function measureRun(string $text, Font $font, float $size): float
    {
        return $this->widths[$font->path."\0".$size][$text] ??= (float) $this->image->queryFontMetrics($this->textDraw($font, $size), $text)['textWidth'];
    }

    protected function drawRun(string $text, Font $font, float $size, float $x, float $baseline, Color $color): void
    {
        $draw = $this->textDraw($font, $size);
        $draw->setFillColor(new ImagickPixel($color->rgba()));
        $this->image->annotateImage($draw, $x, $baseline, 0, $text);
    }

    private function textDraw(Font $font, float $size): ImagickDraw
    {
        $draw = new ImagickDraw;
        $draw->setFont($font->path);
        $draw->setFontSize($size);
        $draw->setTextAntialias(true);

        return $draw;
    }

    private function place(Imagick $layer, int $x, int $y, int $radius): void
    {
        $width = $layer->getImageWidth();
        $height = $layer->getImageHeight();
        $radius = min($radius, intdiv(min($width, $height), 2));

        if ($radius > 0) {
            $mask = new Imagick;
            $mask->newImage($width, $height, new ImagickPixel('transparent'));
            $shape = new ImagickDraw;
            $shape->setFillColor(new ImagickPixel('white'));
            $shape->roundRectangle(0, 0, $width - 1, $height - 1, $radius, $radius);
            $mask->drawImage($shape);
            $layer->compositeImage($mask, Imagick::COMPOSITE_DSTIN, 0, 0);
        }

        $this->image->compositeImage($layer, Imagick::COMPOSITE_OVER, $x, $y);
    }
}
