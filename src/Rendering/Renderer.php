<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Rendering;

use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Exceptions\RenderingFailed;
use Ruvelo\SocialCards\Exceptions\SocialCardsException;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Images\ImageLoader;
use Ruvelo\SocialCards\SocialCards;
use Ruvelo\SocialCards\Theme;
use Throwable;

/**
 * Draws a card to PNG bytes with the configured driver. Stateless and
 * cache-free: SocialCards::generate() is what stores the result.
 */
class Renderer
{
    public const int WIDTH = 1200;

    public const int HEIGHT = 630;

    public function __construct(private readonly ImageLoader $images) {}

    public function render(Card $card): string
    {
        $template = SocialCards::resolveTemplate($card->template);
        $theme = Theme::fromConfig($card->theme);
        $canvas = $this->canvas($theme);

        try {
            $template->draw($canvas, $card, $theme, $this->image($card));
        } catch (SocialCardsException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new RenderingFailed('The '.($card->template ?? SocialCards::defaultTemplate()).' template failed: '.$e->getMessage(), previous: $e);
        }

        return $canvas->png();
    }

    /** `gd` or `imagick`. */
    public static function driver(): string
    {
        $driver = strtolower((string) config('social-cards.driver', 'gd'));

        if (! in_array($driver, ['gd', 'imagick'], true)) {
            throw new RenderingFailed("social-cards.driver is \"{$driver}\": use gd or imagick.");
        }

        if ($driver === 'imagick' && ! extension_loaded('imagick')) {
            throw new RenderingFailed('social-cards.driver is imagick, but the imagick extension isn\'t installed. Use gd, or install it.');
        }

        if ($driver === 'gd' && ! function_exists('imagettftext')) {
            throw new RenderingFailed('GD with FreeType is needed to draw text. Install PHP\'s gd extension with FreeType, or use the imagick driver.');
        }

        return $driver;
    }

    private function canvas(Theme $theme): GdCanvas|ImagickCanvas
    {
        return self::driver() === 'imagick'
            ? new ImagickCanvas(self::WIDTH, self::HEIGHT, $theme->fonts)
            : new GdCanvas(self::WIDTH, self::HEIGHT, $theme->fonts);
    }

    /** The card's image, or null with the reason logged: a card without its photo beats no card. */
    private function image(Card $card): ?Image
    {
        if ($card->image === null) {
            return null;
        }

        try {
            return $this->images->load($card->image);
        } catch (SocialCardsException $e) {
            logger()->warning('Social cards: the image is left out of "'.$card->title.'". '.$e->getMessage());

            return null;
        }
    }
}
