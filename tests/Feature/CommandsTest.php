<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Events\SocialCardsCleared;
use Ruvelo\SocialCards\SocialCards;
use Ruvelo\SocialCards\Tests\TestCase;

class CommandsTest extends TestCase
{
    public function test_clear_deletes_every_stored_card(): void
    {
        Event::fake([SocialCardsCleared::class]);
        $one = SocialCards::generate(Card::make('One'));
        $two = SocialCards::generate(Card::make('Two'));
        Storage::disk('public')->put('elsewhere/keep.png', 'x');

        $this->artisan('social-cards:clear')
            ->expectsOutputToContain('Deleted 2 social cards.')
            ->assertSuccessful();

        Storage::disk('public')->assertMissing([$one, $two]);
        Storage::disk('public')->assertExists('elsewhere/keep.png');
        Event::assertDispatched(SocialCardsCleared::class, fn (SocialCardsCleared $event): bool => $event->count === 2);
    }

    public function test_clear_can_keep_recent_cards(): void
    {
        $old = SocialCards::generate(Card::make('Old'));
        $new = SocialCards::generate(Card::make('New'));
        touch(Storage::disk('public')->path($old), now()->subDays(40)->getTimestamp());

        $this->artisan('social-cards:clear', ['--days' => 30])
            ->expectsOutputToContain('Deleted 1 social card.')
            ->assertSuccessful();

        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);

        $this->artisan('social-cards:clear', ['--days' => 'soon'])->assertFailed();
    }

    public function test_a_cleared_card_is_drawn_again_on_its_next_request(): void
    {
        $card = Card::make('Comes back');
        $this->get(SocialCards::url($card))->assertOk();

        SocialCards::clear();
        Storage::disk('public')->assertMissing(SocialCards::path($card));

        $this->get(SocialCards::url($card))->assertOk();
        Storage::disk('public')->assertExists(SocialCards::path($card));
        $this->assertTrue(SocialCards::forget($card));
        $this->assertFalse(SocialCards::forget($card));
    }

    public function test_preview_writes_a_png(): void
    {
        $file = sys_get_temp_dir().'/social-card-preview-'.getmypid().'.png';

        try {
            $this->artisan('social-cards:preview', ['title' => 'Preview me', '--description' => 'Without a browser', '--template' => 'split', '--output' => $file])
                ->expectsOutputToContain('1200×630')
                ->assertSuccessful();

            $this->assertPng((string) file_get_contents($file));
        } finally {
            @unlink($file);
        }

        $this->artisan('social-cards:preview', ['title' => 'Nope', '--template' => 'missing'])->assertFailed();
    }
}
