<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests;

use Illuminate\Support\Facades\Storage;
use Orchestra\Testbench\TestCase as Orchestra;
use Ruvelo\SocialCards\SocialCards;
use Ruvelo\SocialCards\SocialCardsServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        SocialCards::flush();
        Storage::fake('public');
    }

    protected function getPackageProviders($app): array
    {
        return [SocialCardsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('s', 32)));
        $app['config']->set('app.url', 'https://example.test');
        $app['config']->set('app.name', 'Halyard');
        $app['config']->set('social-cards.site_name', 'Halyard');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('queue.default', 'sync');
    }

    /** A PNG's width and height, read from its header. */
    protected function assertPng(string $bytes, int $width = 1200, int $height = 630): void
    {
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $bytes);
        $info = getimagesizefromstring($bytes);
        $this->assertNotFalse($info);
        $this->assertSame([$width, $height], [$info[0], $info[1]]);
    }

    /** The colour at a point of a PNG, as #rrggbb. */
    protected function pixel(string $png, int $x, int $y): string
    {
        $image = imagecreatefromstring($png);
        $this->assertNotFalse($image);
        $rgb = imagecolorat($image, $x, $y);
        $this->assertNotFalse($rgb);

        return sprintf('#%06x', $rgb & 0xFFFFFF);
    }

    protected function fixture(string $name): string
    {
        return __DIR__.'/Fixtures/'.$name;
    }
}
