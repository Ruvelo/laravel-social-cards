<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\SocialCards;
use Ruvelo\SocialCards\Tests\Fixtures\Post;
use Ruvelo\SocialCards\Tests\TestCase;

class MetaTagsTest extends TestCase
{
    public function test_one_tag_outputs_open_graph_and_x_card_tags(): void
    {
        $html = Blade::render('<x-social-cards::meta :title="$title" :description="$description" />', [
            'title' => 'Release notes for 3.0',
            'description' => 'Everything new this month.',
        ]);

        $image = SocialCards::url(Card::make('Release notes for 3.0', 'Everything new this month.'));

        $this->assertStringContainsString('<meta property="og:type" content="website">', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Release notes for 3.0">', $html);
        $this->assertStringContainsString('<meta property="og:description" content="Everything new this month.">', $html);
        $this->assertStringContainsString('<meta property="og:url" content="'.url()->current().'">', $html);
        $this->assertStringContainsString('<meta property="og:site_name" content="Halyard">', $html);
        $this->assertStringContainsString('<meta property="og:image" content="'.e($image).'">', $html);
        $this->assertStringContainsString('<meta property="og:image:width" content="1200">', $html);
        $this->assertStringContainsString('<meta property="og:image:height" content="630">', $html);
        $this->assertStringContainsString('<meta property="og:image:type" content="image/png">', $html);
        $this->assertStringContainsString('<meta property="og:image:alt" content="Release notes for 3.0">', $html);
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
        $this->assertStringContainsString('<meta name="twitter:title" content="Release notes for 3.0">', $html);
        $this->assertStringContainsString('<meta name="twitter:description" content="Everything new this month.">', $html);
        $this->assertStringContainsString('<meta name="twitter:image" content="'.e($image).'">', $html);
        $this->assertStringNotContainsString('twitter:site', $html);
    }

    public function test_the_image_url_is_absolute_signed_and_keyed_by_content(): void
    {
        $url = SocialCards::url(Card::make('Hello'));

        $this->assertMatchesRegularExpression('#^'.preg_quote(url('/'), '#').'/social-cards/[a-f0-9]{40}\.png\?card=[A-Za-z0-9_-]+&signature=[a-f0-9]{64}$#', $url);
        $this->assertNotSame($url, SocialCards::url(Card::make('Hello again')));
        $this->assertSame($url, SocialCards::url(Card::make('  Hello ')));
    }

    public function test_a_fresh_deploy_of_the_same_logo_keeps_the_keys(): void
    {
        $logo = sys_get_temp_dir().'/social-cards-logo-'.uniqid().'.png';
        copy($this->fixture('logo.png'), $logo);
        config(['social-cards.logo' => $logo]);

        try {
            $key = SocialCards::key(Card::make('Hello'));

            touch($logo, time() + 86400);
            clearstatcache();

            $this->assertSame($key, SocialCards::key(Card::make('Hello')));
        } finally {
            @unlink($logo);
        }
    }

    public function test_text_is_escaped_and_cleaned(): void
    {
        $html = Blade::render('<x-social-cards::meta :title="$title" :description="$description" />', [
            'title' => 'Tom & Jerry "live" <script>alert(1)</script>',
            'description' => "<p>An <strong>HTML</strong>\n excerpt &amp; more</p>",
        ]);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('content="Tom &amp; Jerry &quot;live&quot; alert(1)"', $html);
        $this->assertStringContainsString('<meta property="og:description" content="An HTML excerpt &amp; more">', $html);
    }

    public function test_options(): void
    {
        config(['social-cards.twitter.site' => 'halyard']);

        $html = Blade::render('<x-social-cards::meta title="Pricing" type="article" url="https://example.test/pricing" site-name="Halyard Billing" alt="Our plans" template="split" />');

        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);
        $this->assertStringContainsString('<meta property="og:url" content="https://example.test/pricing">', $html);
        $this->assertStringContainsString('<meta property="og:site_name" content="Halyard Billing">', $html);
        $this->assertStringContainsString('<meta property="og:image:alt" content="Our plans">', $html);
        $this->assertStringContainsString('<meta name="twitter:site" content="@halyard">', $html);
        $this->assertStringNotContainsString('og:description', $html);
        $this->assertStringContainsString(e(SocialCards::url(Card::make('Pricing', template: 'split'))), $html);
    }

    public function test_a_card_object_or_a_model(): void
    {
        $card = Card::make('From a card', 'With a description');

        $html = Blade::render('<x-social-cards::meta :card="$card" />', ['card' => $card]);
        $this->assertStringContainsString('<meta property="og:title" content="From a card">', $html);

        $post = new Post(['title' => 'From a model', 'excerpt' => 'Saved or not']);
        $html = Blade::render('<x-social-cards::meta :for="$post" />', ['post' => $post]);
        $this->assertStringContainsString('<meta property="og:title" content="From a model">', $html);
        $this->assertStringContainsString(e($post->socialCardUrl()), $html);
    }

    public function test_a_title_is_required(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('needs a title');

        Blade::render('<x-social-cards::meta :title="$title" />', ['title' => '  ']);
    }
}
