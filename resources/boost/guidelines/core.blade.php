@verbatim
## Laravel Social Cards (ruvelo/laravel-social-cards)

Share images for pages: `<x-social-cards::meta>` outputs the Open Graph and X (Twitter) card tags, and `og:image` points to a signed route that draws a 1200×630 PNG with GD (no headless browser, no Node), stores it on a disk and serves the stored file afterwards.

### Setup

Put the component in the page's `<head>`, once per page:

<code-snippet name="Meta tags in the head" lang="blade">
<head>
    <title>{{ $post->title }}</title>
    <x-social-cards::meta :title="$post->title" :description="$post->excerpt" />
</head>
</code-snippet>

Options: `image` (a background or side image), `template` (`simple`, `image`, `split` or a registered name), `:data` (extra values for custom templates), `:theme` (per-card colours), `type` (`og:type`, default `website`), `url`, `site-name`, `alt`. Or pass `:card="$card"` or `:for="$model"`.

- Look: `social-cards.template`, `social-cards.theme` (hex colours), `social-cards.logo` (PNG/JPEG/WebP path; not SVG), `social-cards.site_name`.
- Storage: `social-cards.disk` (default `public`) and `social-cards.serve` (`file`, or `redirect` to the disk URL).
- Text is cleaned (tags stripped, whitespace collapsed) and capped by `social-cards.limits`; long titles shrink, wrap and finally end with an ellipsis. Emoji and characters the font lacks are left out; add `social-cards.fonts.fallbacks` for CJK and other scripts.

### Models

<code-snippet name="A model that describes its card and draws it on save" lang="php">
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Concerns\GeneratesSocialCard;
use Ruvelo\SocialCards\Contracts\HasSocialCard;

class Post extends Model implements HasSocialCard
{
    use GeneratesSocialCard;

    public function toSocialCard(): Card
    {
        return Card::make($this->title, $this->excerpt, image: $this->cover_path, template: 'image');
    }
}

// In the view: <x-social-cards::meta :for="$post" />
// For an API: $post->socialCardUrl()
</code-snippet>

Pre-generation runs `GenerateSocialCard` on `social-cards.pregenerate.queue` after commit; turn it off with `social-cards.pregenerate.enabled`.

### Custom templates

<code-snippet name="A template of your own" lang="php">
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Contracts\Canvas;
use Ruvelo\SocialCards\Contracts\Template;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Theme;

class EventCard implements Template
{
    public function version(): string { return '1'; } // bump to redraw stored cards

    public function draw(Canvas $canvas, Card $card, Theme $theme, ?Image $image): void
    {
        $canvas->fill($theme->background());
        $canvas->text($card->title, 72, 160, 1056, ['font' => 'bold', 'size' => 72, 'min_size' => 44, 'max_lines' => 3, 'color' => $theme->text()]);
        $canvas->text((string) $card->get('date'), 72, 520, 1056, ['size' => 32, 'color' => $theme->accent()]);
    }
}

// In a service provider's boot(): SocialCards::template('event', EventCard::class);
// <x-social-cards::meta :title="$event->name" template="event" :data="['date' => $event->starts_at->toFormattedDateString()]" />
</code-snippet>

Canvas methods: `fill`, `rectangle` (with radius), `gradient` (horizontal, vertical, diagonal), `image` (cover or contain), `layout` + `draw` (measure text before placing it), `text`, `measure`. Fonts are `regular`, `bold` or a font file path.

### Images and safety

- Card images are paths under `public/`, files inside `social-cards.images.roots`, or URLs on the app itself. Remote URLs are refused unless `social-cards.images.remote.enabled` is true and the host is in `social-cards.images.remote.hosts`; private and reserved addresses are always refused and redirects aren't followed.
- An image that can't be used is logged and left out; the card is still drawn.
- Image URLs are signed with `APP_KEY`. Don't build `/social-cards/...` URLs by hand: use `SocialCards::url($card)`.

### PHP API

<code-snippet name="SocialCards facade-style API" lang="php">
use Ruvelo\SocialCards\SocialCards;

SocialCards::url($card);        // signed og:image URL
SocialCards::generate($card);   // draw and store now; returns the disk path
SocialCards::render($card);     // PNG bytes, nothing stored
SocialCards::forget($card);     // delete one stored card
SocialCards::clear(days: 30);   // delete stored cards older than 30 days
</code-snippet>

Commands: `php artisan social-cards:clear [--days=30]`, `php artisan social-cards:preview "Title" --template=split --output=card.png` (to check a design without a browser).

### Don't

- Don't install Browsershot, Puppeteer or Chromium for share images: this package draws them in PHP.
- Don't pass user-typed URLs as images expecting them to be fetched: only listed hosts are, and that's on purpose.
- Don't use SVG logos: GD can't read them. Export a PNG.
- Don't hand-write `og:image` tags next to the component: it outputs all of them.
@endverbatim
