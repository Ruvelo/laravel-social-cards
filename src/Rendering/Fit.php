<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Rendering;

/**
 * Where an image goes in a box: `cover` crops the source to the box's
 * shape; `contain` shrinks the box to the image's shape, centred.
 */
final class Fit
{
    /**
     * @return array{x: int, y: int, width: int, height: int, sourceX: int, sourceY: int, sourceWidth: int, sourceHeight: int}
     */
    public static function box(int $imageWidth, int $imageHeight, int $width, int $height, string $fit): array
    {
        $imageRatio = $imageWidth / max(1, $imageHeight);
        $boxRatio = $width / max(1, $height);

        if ($fit === 'contain') {
            [$w, $h] = $imageRatio > $boxRatio
                ? [$width, max(1, (int) round($width / $imageRatio))]
                : [max(1, (int) round($height * $imageRatio)), $height];

            return [
                'x' => intdiv($width - $w, 2), 'y' => intdiv($height - $h, 2), 'width' => $w, 'height' => $h,
                'sourceX' => 0, 'sourceY' => 0, 'sourceWidth' => $imageWidth, 'sourceHeight' => $imageHeight,
            ];
        }

        [$sw, $sh] = $imageRatio > $boxRatio
            ? [max(1, (int) round($imageHeight * $boxRatio)), $imageHeight]
            : [$imageWidth, max(1, (int) round($imageWidth / $boxRatio))];

        return [
            'x' => 0, 'y' => 0, 'width' => $width, 'height' => $height,
            'sourceX' => intdiv($imageWidth - $sw, 2), 'sourceY' => intdiv($imageHeight - $sh, 2), 'sourceWidth' => $sw, 'sourceHeight' => $sh,
        ];
    }
}
