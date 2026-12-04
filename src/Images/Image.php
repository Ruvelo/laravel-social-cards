<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Images;

use Ruvelo\SocialCards\Exceptions\InvalidImage;

/**
 * An image's bytes, checked: a PNG, JPEG, GIF or WebP within the size
 * limits. Built by the ImageLoader; templates pass it to Canvas::image().
 */
final readonly class Image
{
    public const array TYPES = [
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_GIF => 'image/gif',
        IMAGETYPE_WEBP => 'image/webp',
    ];

    private function __construct(
        public string $bytes,
        public int $width,
        public int $height,
        public string $mime,
    ) {}

    /**
     * @param  int  $maxBytes  refuse files larger than this
     * @param  int  $maxPixels  refuse images with more pixels than this, before decoding them
     */
    public static function fromBytes(string $bytes, int $maxBytes, int $maxPixels, string $source = 'The image'): self
    {
        if ($bytes === '') {
            throw new InvalidImage("{$source} is empty.");
        }

        if (strlen($bytes) > $maxBytes) {
            throw new InvalidImage("{$source} is larger than the ".self::megabytes($maxBytes).' limit (social-cards.images.max_bytes).');
        }

        // Reads the header only, so a small file claiming huge dimensions
        // is refused before anything is decoded.
        $info = @getimagesizefromstring($bytes);

        if ($info === false || ! isset(self::TYPES[$info[2]])) {
            throw new InvalidImage("{$source} isn't a PNG, JPEG, GIF or WebP image.");
        }

        [$width, $height] = [$info[0], $info[1]];

        if ($width < 1 || $height < 1 || $width * $height > $maxPixels) {
            throw new InvalidImage("{$source} is {$width}×{$height}: more pixels than social-cards.images.max_pixels allows.");
        }

        return new self($bytes, $width, $height, self::TYPES[$info[2]]);
    }

    public function fingerprint(): string
    {
        return hash('xxh128', $this->bytes);
    }

    private static function megabytes(int $bytes): string
    {
        return round($bytes / 1048576, 1).' MB';
    }
}
