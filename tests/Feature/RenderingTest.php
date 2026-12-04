<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Exceptions\RenderingFailed;
use Ruvelo\SocialCards\SocialCards;
use Ruvelo\SocialCards\Tests\TestCase;

class RenderingTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function templatesAndDrivers(): array
    {
        $cases = [];

        foreach (['gd', 'imagick'] as $driver) {
            foreach (['simple', 'image', 'split'] as $template) {
                $cases["{$template} with {$driver}"] = [$template, $driver];
            }
        }

        return $cases;
    }

    #[DataProvider('templatesAndDrivers')]
    public function test_every_built_in_template_draws_a_1200_by_630_png(string $template, string $driver): void
    {
        if ($driver === 'imagick' && ! extension_loaded('imagick')) {
            $this->markTestSkipped('The imagick extension is not installed.');
        }

        config(['social-cards.driver' => $driver, 'social-cards.images.roots' => [$this->fixture('')]]);

        $png = SocialCards::render(Card::make(
            'Ship faster with small, boring Laravel packages',
            'A practical guide to the drop-in packages that save you a week of work.',
            image: $this->fixture('photo-small.jpg'),
            template: $template,
        ));

        $this->assertPng($png);

        // Without an image, and with the logo.
        config(['social-cards.logo' => $this->fixture('logo.png')]);
        $this->assertPng(SocialCards::render(Card::make('No image', template: $template)));
    }

    public function test_colours_come_from_the_theme_and_the_card(): void
    {
        $this->assertSame('#ffffff', $this->pixel(SocialCards::render(Card::make('Plain')), 20, 600));

        config(['social-cards.theme.background' => '#11111c']);
        $this->assertSame('#11111c', $this->pixel(SocialCards::render(Card::make('Dark')), 20, 600));

        $this->assertSame('#fdf6e3', $this->pixel(SocialCards::render(Card::make('Per card', theme: ['background' => '#fdf6e3'])), 20, 600));
    }

    public function test_the_image_template_shows_the_image(): void
    {
        config(['social-cards.images.roots' => [$this->fixture('')]]);

        $with = SocialCards::render(Card::make('Photo', image: $this->fixture('photo-small.jpg'), template: 'image'));
        $without = SocialCards::render(Card::make('Photo', template: 'image'));

        $this->assertNotSame($this->pixel($with, 600, 20), $this->pixel($without, 600, 20));
    }

    public function test_an_image_that_is_not_allowed_is_left_out_not_fatal(): void
    {
        $png = SocialCards::render(Card::make('Still a card', image: '/etc/passwd', template: 'image'));

        $this->assertPng($png);
        $this->assertSame(
            $this->pixel(SocialCards::render(Card::make('Still a card', template: 'image')), 600, 20),
            $this->pixel($png, 600, 20),
        );
    }

    public function test_emoji_and_other_scripts_are_safe(): void
    {
        $this->assertPng(SocialCards::render(Card::make('Launch day 🚀🎉 — café, naïve, Ελληνικά, Русский, 日本語', 'Family emoji 👨‍👩‍👧 and flags 🇫🇷 are skipped')));
        $this->assertPng(SocialCards::render(Card::make('🚀🚀🚀')));
    }

    public function test_an_unknown_driver_is_explained(): void
    {
        config(['social-cards.driver' => 'chromium']);

        $this->expectException(RenderingFailed::class);
        $this->expectExceptionMessage('use gd or imagick');

        SocialCards::render(Card::make('Nope'));
    }
}
