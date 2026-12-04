<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Unit;

use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Exceptions\InvalidCard;
use Ruvelo\SocialCards\SocialCards;
use Ruvelo\SocialCards\Tests\TestCase;

class CardTest extends TestCase
{
    public function test_text_is_cleaned(): void
    {
        $card = Card::make("  Hello\n\n<b>world</b> &amp; friends\u{0007} ", "<p>Line one</p>\r\n<p>Line two</p>");

        $this->assertSame('Hello world & friends', $card->title);
        $this->assertSame('Line one Line two', $card->description);
    }

    public function test_long_text_is_cut_at_a_word_with_an_ellipsis(): void
    {
        $card = Card::make(str_repeat('Lorem ipsum ', 40), str_repeat('dolor sit ', 60));

        $this->assertLessThanOrEqual(200, mb_strlen($card->title));
        $this->assertStringEndsWith('…', $card->title);
        $this->assertStringEndsWith('m…', $card->title);
        $this->assertLessThanOrEqual(300, mb_strlen((string) $card->description));

        config(['social-cards.limits.title' => 20]);
        $this->assertSame('Twenty characters…', Card::make('Twenty characters are not enough')->title);
    }

    public function test_multibyte_text_is_kept_and_invalid_utf8_is_repaired(): void
    {
        $this->assertSame('日本語のタイトル 🚀', Card::make('日本語のタイトル 🚀')->title);
        $this->assertSame('Caf? au lait', Card::make("Caf\xE9 au lait")->title);
    }

    public function test_a_title_is_required(): void
    {
        $this->expectException(InvalidCard::class);

        Card::make(" \n <br> ");
    }

    public function test_template_names_colours_and_data_are_validated(): void
    {
        foreach ([
            fn () => Card::make('T', template: '../etc'),
            fn () => Card::make('T', theme: ['background' => 'red']),
            fn () => Card::make('T', theme: ['shadow' => '#000000']),
            fn () => Card::make('T', data: ['nested' => ['no']]),
            fn () => Card::make('T', data: ['bad key!' => 1]),
            fn () => Card::make('T', data: array_fill_keys(array_map(fn (int $i): string => "k{$i}", range(1, 21)), 1)),
            fn () => Card::make('T', image: "/images/a\n.png"),
            fn () => Card::make('T', image: str_repeat('a', 2049)),
        ] as $i => $make) {
            try {
                $make();
                $this->fail("Case {$i} should have been refused.");
            } catch (InvalidCard) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_it_round_trips_through_a_url(): void
    {
        $card = Card::make('Title', 'Description', '/images/cover.jpg', 'split', ['author' => 'Maya', 'count' => 3], ['accent' => '#E11D48']);

        $this->assertEquals($card, Card::fromArray($card->toArray()));
        $this->assertEquals($card, SocialCards::decode(SocialCards::encode($card)));
        $this->assertSame('#e11d48', $card->theme['accent']);
        $this->assertSame('Maya', $card->get('author'));
        $this->assertSame(['t' => 'Only a title'], Card::make('Only a title')->toArray());
    }

    public function test_garbage_in_a_url_is_refused(): void
    {
        foreach (['', 'not base64!', base64_encode('"just a string"'), base64_encode('{"d":"no title"}')] as $encoded) {
            try {
                SocialCards::decode($encoded);
                $this->fail("{$encoded} should have been refused.");
            } catch (InvalidCard) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_with_methods_return_copies(): void
    {
        $card = Card::make('One');
        $other = $card->withTitle('Two')->withTemplate('image')->withImage('/a.png')->withData(['x' => 1])->withTheme(['accent' => '#000']);

        $this->assertSame('One', $card->title);
        $this->assertSame(['Two', 'image', '/a.png', ['x' => 1], ['accent' => '#000']], [$other->title, $other->template, $other->image, $other->data, $other->theme]);
    }
}
