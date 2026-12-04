<?php

declare(strict_types=1);

/*
 * Draws the sample cards shown in the README, with the package itself.
 *
 *   php demo/samples.php <output-dir>
 *
 * Boots a bare Laravel app (Testbench), paints a landscape "photo" and a
 * logo with GD so the repository needs no stock images, then renders each
 * built-in template.
 */

use Orchestra\Testbench\Foundation\Application;
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\SocialCards;
use Ruvelo\SocialCards\SocialCardsServiceProvider;

require __DIR__.'/../vendor/autoload.php';

$out = rtrim($argv[1] ?? __DIR__.'/../art', '/');
$work = sys_get_temp_dir().'/social-cards-demo-'.getmypid();

foreach ([
    'APP_ENV' => 'testing',
    'APP_NAME' => 'Halyard',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
    'APP_URL' => 'https://halyard.dev',
] as $key => $value) {
    putenv("{$key}={$value}");
    $_ENV[$key] = $_SERVER[$key] = $value;
}

@mkdir($out, 0777, true);
@mkdir($work, 0777, true);

$app = Application::create(basePath: null, options: ['extra' => ['providers' => [SocialCardsServiceProvider::class]]]);
$app['config']->set('social-cards.site_name', 'Halyard');
$app['config']->set('social-cards.images.roots', [$work]);

landscape("{$work}/harbour.jpg");
logo("{$work}/logo.png");

$cards = [
    'simple' => [Card::make(
        'Ship faster with small, boring Laravel packages',
        'A practical guide to the drop-in packages that save you a week of work, and how to pick them.',
    ), []],
    'simple-dark-logo' => [Card::make(
        'Invoices your customers actually pay on time',
        'Reminders, card retries and a payment page in your colours.',
        theme: ['background' => '#11111c', 'text' => '#f1f1f8', 'muted' => '#b6b6cc', 'accent' => '#8f9bff'],
    ), ['social-cards.logo' => "{$work}/logo.png"]],
    'image' => [Card::make(
        'A weekend sailing the north coast',
        'Three harbours, two storms and one very patient crew.',
        image: "{$work}/harbour.jpg",
        template: 'image',
    ), []],
    'split' => [Card::make(
        'Halyard 3.0: recurring billing for teams',
        'Seats, usage and annual plans on one invoice.',
        template: 'split',
    ), ['social-cards.logo' => "{$work}/logo.png"]],
    'split-photo' => [Card::make(
        'How we cut our cloud bill in half',
        'Fewer servers, smarter caches and one surprising database index.',
        image: "{$work}/harbour.jpg",
        template: 'split',
    ), []],
    'long-title' => [Card::make(
        'When the title is far too long for one card: it shrinks to fit, wraps over a few lines, and only as a last resort ends with an ellipsis so nothing spills off the edge of the image',
        'The description makes way for the title.',
    ), []],
];

foreach ($cards as $name => [$card, $config]) {
    $previous = [];

    foreach ($config as $key => $value) {
        $previous[$key] = config($key);
        config([$key => $value]);
    }

    file_put_contents("{$out}/{$name}.png", SocialCards::render($card));
    echo "{$out}/{$name}.png\n";

    config($previous);
}

array_map('unlink', glob("{$work}/*") ?: []);
rmdir($work);

/** A harbour at dusk: sky, sun, hills, water and a few boats. */
function landscape(string $path): void
{
    [$w, $h] = [1600, 1000];
    $im = imagecreatetruecolor($w, $h);
    imagealphablending($im, true);

    $band = static function (float $t, array $from, array $to) use ($im): int {
        return (int) imagecolorallocate($im, ...array_map(fn ($a, $b) => (int) round($a + ($b - $a) * $t), $from, $to));
    };

    for ($y = 0; $y < 620; $y++) {
        imageline($im, 0, $y, $w, $y, $band($y / 620, [38, 52, 120], [250, 170, 120]));
    }

    imagefilledellipse($im, 1080, 540, 220, 220, (int) imagecolorallocatealpha($im, 255, 236, 200, 20));

    foreach ([[540, [92, 84, 140], 0.0035, 60], [585, [60, 58, 104], 0.006, 40], [615, [36, 38, 72], 0.011, 22]] as [$base, $rgb, $freq, $amp]) {
        $color = (int) imagecolorallocate($im, ...$rgb);

        for ($x = 0; $x < $w; $x++) {
            $top = (int) ($base - $amp * (sin($x * $freq) + 0.5 * sin($x * $freq * 2.7 + 1)));
            imageline($im, $x, $top, $x, 640, $color);
        }
    }

    for ($y = 620; $y < $h; $y++) {
        imageline($im, 0, $y, $w, $y, $band(($y - 620) / 380, [70, 70, 120], [18, 24, 52]));
    }

    for ($i = 0; $i < 60; $i++) {
        $y = 630 + $i * 6;
        $glow = (int) imagecolorallocatealpha($im, 255, 214, 160, 60 + $i);
        imageline($im, 1080 - 90 + $i, $y, 1080 + 90 - $i, $y, $glow);
    }

    foreach ([[300, 760, 1.0], [620, 700, 0.7], [1400, 820, 1.2]] as [$bx, $by, $s]) {
        $hull = (int) imagecolorallocate($im, 14, 16, 30);
        imagefilledpolygon($im, [(int) ($bx - 90 * $s), $by, (int) ($bx + 90 * $s), $by, (int) ($bx + 60 * $s), (int) ($by + 30 * $s), (int) ($bx - 60 * $s), (int) ($by + 30 * $s)], $hull);
        imageline($im, $bx, (int) ($by - 170 * $s), $bx, $by, $hull);
        imagefilledpolygon($im, [$bx + 4, (int) ($by - 160 * $s), $bx + 4, (int) ($by - 12 * $s), (int) ($bx + 80 * $s), (int) ($by - 12 * $s)], (int) imagecolorallocate($im, 236, 226, 214));
    }

    imagejpeg($im, $path, 88);
}

/** A round green logo with an H, on transparency. */
function logo(string $path): void
{
    $size = 512;
    $im = imagecreatetruecolor($size, $size);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    imagefilledrectangle($im, 0, 0, $size - 1, $size - 1, (int) imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagealphablending($im, true);
    imagefilledellipse($im, 256, 256, 500, 500, (int) imagecolorallocate($im, 14, 124, 102));
    $white = (int) imagecolorallocate($im, 255, 255, 255);
    imagefilledrectangle($im, 156, 140, 212, 372, $white);
    imagefilledrectangle($im, 300, 140, 356, 372, $white);
    imagefilledrectangle($im, 156, 228, 356, 284, $white);
    imagepng($im, $path);
}
