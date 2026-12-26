<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Events\SocialCardGenerated;
use Ruvelo\SocialCards\SocialCards;
use Ruvelo\SocialCards\Tests\Fixtures\SolidTemplate;
use Ruvelo\SocialCards\Tests\TestCase;

class CardRouteTest extends TestCase
{
    public function test_the_first_request_draws_and_stores_a_1200_by_630_png(): void
    {
        $card = Card::make('Hello from Halyard', 'A short description.');

        $response = $this->get(SocialCards::url($card));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('max-age=604800', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        $this->assertPng((string) $response->getContent());

        $path = SocialCards::path($card);
        $this->assertStringStartsWith('social-cards/', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame(Storage::disk('public')->get($path), $response->getContent());
    }

    public function test_later_requests_serve_the_stored_file(): void
    {
        Event::fake([SocialCardGenerated::class]);
        $url = SocialCards::url(Card::make('Drawn once'));

        $first = $this->get($url)->assertOk()->getContent();
        $second = $this->get($url)->assertOk()->getContent();

        $this->assertSame($first, $second);
        Event::assertDispatchedTimes(SocialCardGenerated::class, 1);
    }

    public function test_it_can_redirect_to_the_stored_file(): void
    {
        config(['social-cards.serve' => 'redirect']);
        $card = Card::make('Redirected');

        $this->get(SocialCards::url($card))
            ->assertRedirect(Storage::disk('public')->url(SocialCards::path($card)));

        Storage::disk('public')->assertExists(SocialCards::path($card));
    }

    public function test_unsigned_or_tampered_urls_are_refused(): void
    {
        $url = SocialCards::url(Card::make('Signed'));

        $this->get(preg_replace('/&signature=.*$/', '', $url))->assertForbidden();
        // Change the signature's last character (to something it isn't).
        $this->get(substr($url, 0, -1).(str_ends_with($url, '0') ? '1' : '0'))->assertForbidden();

        $other = SocialCards::encode(Card::make('Something the app never described'));
        $this->get((string) preg_replace('/card=[^&]+/', 'card='.$other, $url))->assertForbidden();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_signatures_survive_a_different_host_or_scheme(): void
    {
        $url = SocialCards::url(Card::make('Behind a proxy'));

        $this->get(str_replace(url('/'), 'https://www.example.test', $url))->assertOk();
    }

    public function test_absolute_signatures_can_be_required(): void
    {
        config(['social-cards.signed_urls.absolute' => true]);
        $url = SocialCards::url(Card::make('Absolute'));

        $this->get($url)->assertOk();
        $this->get(str_replace(url('/'), 'https://elsewhere.test', $url))->assertForbidden();
    }

    public function test_a_change_of_content_theme_or_template_version_makes_a_new_card(): void
    {
        SocialCards::template('solid', SolidTemplate::class);
        $card = Card::make('Same title', template: 'solid');
        $key = SocialCards::key($card);

        $this->assertNotSame($key, SocialCards::key($card->withTitle('Other title')));
        $this->assertNotSame($key, SocialCards::key($card->withDescription('Now with a description')));
        $this->assertNotSame($key, SocialCards::key($card->withTheme(['accent' => '#e11d48'])));
        $this->assertSame($key, SocialCards::key(Card::make('Same title', template: 'solid')));

        config(['social-cards.theme.background' => '#000000']);
        $this->assertNotSame($key, $themed = SocialCards::key($card));

        SolidTemplate::$version = '2';
        $this->assertNotSame($themed, SocialCards::key($card));
        SolidTemplate::$version = '1';
    }

    public function test_a_signed_url_for_a_template_that_is_gone_is_a_404(): void
    {
        SocialCards::template('solid', SolidTemplate::class);
        $url = SocialCards::url(Card::make('Soon gone', template: 'solid'));
        SocialCards::flush();

        $this->get($url)->assertNotFound();
    }

    public function test_the_route_only_matches_card_keys(): void
    {
        $this->assertSame('/social-cards/'.str_repeat('a', 40).'.png', route('social-cards.show', ['key' => str_repeat('a', 40)], false));
        $this->get('/social-cards/not-a-key.png')->assertNotFound();
    }
}
