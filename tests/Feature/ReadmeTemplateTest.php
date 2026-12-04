<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Contracts\Canvas;
use Ruvelo\SocialCards\Contracts\Template;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\SocialCards;
use Ruvelo\SocialCards\Tests\TestCase;
use Ruvelo\SocialCards\Theme;

/** The examples in the README, run as written. */
class ReadmeTemplateTest extends TestCase
{
    public function test_the_event_card_example(): void
    {
        SocialCards::template('event', new class implements Template
        {
            public function version(): string
            {
                return '1';
            }

            public function draw(Canvas $canvas, Card $card, Theme $theme, ?Image $image): void
            {
                $canvas->gradient(0, 0, 1200, 630, $theme->accent(), $theme->accentAlt(), 'diagonal');

                $title = $canvas->text($card->title, 80, 140, 1040, [
                    'font' => 'bold', 'size' => 80, 'min_size' => 48, 'max_lines' => 3, 'color' => '#ffffff',
                ]);

                $canvas->rectangle(80, 140 + $title->height() + 32, 360, 64, '#ffffff', 32);
                $canvas->text((string) $card->get('date'), 80, 140 + $title->height() + 44, 360, [
                    'font' => 'bold', 'size' => 30, 'color' => $theme->accent(), 'align' => 'center',
                ]);
            }
        });

        $png = SocialCards::render(Card::make('Laracon in the park', template: 'event', data: ['date' => '12 June']));

        $this->assertPng($png);
        $this->assertSame('#3d4eff', $this->pixel($png, 0, 0));
    }

    public function test_storage_url_paths_are_read_from_the_public_disk(): void
    {
        $image = imagecreatetruecolor(30, 20);
        ob_start();
        imagepng($image);
        Storage::build(['driver' => 'local', 'root' => storage_path('app/public')])->put('covers/readme-test.png', (string) ob_get_clean());

        try {
            $this->assertSame(30, SocialCards::image('/storage/covers/readme-test.png')->width);
        } finally {
            @unlink(storage_path('app/public/covers/readme-test.png'));
            @rmdir(storage_path('app/public/covers'));
        }
    }
}
