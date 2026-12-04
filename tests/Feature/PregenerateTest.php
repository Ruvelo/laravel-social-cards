<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Ruvelo\SocialCards\Jobs\GenerateSocialCard;
use Ruvelo\SocialCards\SocialCards;
use Ruvelo\SocialCards\Tests\Fixtures\Post;
use Ruvelo\SocialCards\Tests\TestCase;

class PregenerateTest extends TestCase
{
    protected function defineDatabaseMigrations(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('excerpt')->nullable();
            $table->timestamps();
        });
    }

    public function test_saving_a_model_draws_its_card(): void
    {
        $post = Post::create(['title' => 'Drawn on save', 'excerpt' => 'Before anyone asks for it.']);

        Storage::disk('public')->assertExists(SocialCards::path($post->toSocialCard()));

        $post->update(['title' => 'A new title']);
        Storage::disk('public')->assertExists(SocialCards::path($post->toSocialCard()));
        $this->assertCount(2, Storage::disk('public')->allFiles('social-cards'));
    }

    public function test_it_queues_on_the_configured_queue(): void
    {
        Queue::fake();
        config(['social-cards.pregenerate.queue' => 'images']);

        $post = Post::create(['title' => 'Queued']);

        Queue::assertPushedOn('images', GenerateSocialCard::class, fn (GenerateSocialCard $job): bool => $job->card->title === 'Queued');
        $this->assertStringContainsString('/social-cards/'.SocialCards::key($post->toSocialCard()).'.png', $post->socialCardUrl());
    }

    public function test_it_can_be_turned_off(): void
    {
        Queue::fake();
        config(['social-cards.pregenerate.enabled' => false]);

        Post::create(['title' => 'Not yet']);

        Queue::assertNothingPushed();
    }

    public function test_a_card_that_cannot_be_drawn_never_stops_a_save(): void
    {
        $post = Post::create(['title' => '<p> </p>']);
        $this->assertTrue($post->exists);

        config(['social-cards.template' => 'missing']);
        $post->update(['title' => 'Template gone']);
        $this->assertSame('Template gone', $post->fresh()?->title);
        $this->assertSame([], Storage::disk('public')->allFiles('social-cards'));
    }
}
