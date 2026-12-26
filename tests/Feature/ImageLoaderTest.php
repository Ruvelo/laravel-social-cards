<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Ruvelo\SocialCards\Exceptions\ImageNotAllowed;
use Ruvelo\SocialCards\Exceptions\InvalidImage;
use Ruvelo\SocialCards\Images\HostResolver;
use Ruvelo\SocialCards\Images\ImageLoader;
use Ruvelo\SocialCards\Tests\Fixtures\FakeResolver;
use Ruvelo\SocialCards\Tests\TestCase;
use Throwable;

class ImageLoaderTest extends TestCase
{
    private FakeResolver $dns;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->app->instance(HostResolver::class, $this->dns = new FakeResolver);
    }

    public function test_remote_images_are_off_by_default(): void
    {
        $this->assertRefused('https://images.example.com/cover.jpg', ImageNotAllowed::class, 'Remote images are off');
        Http::assertNothingSent();
    }

    public function test_only_listed_hosts_are_fetched(): void
    {
        $this->allowRemote(['images.example.com', '*.cdn.example.net']);
        $this->dns->records = ['images.example.com' => ['93.184.216.34'], 'eu.cdn.example.net' => ['93.184.216.35'], 'evil.test' => ['93.184.216.36']];
        Http::fake(['*' => Http::response($this->png(), 200, ['Content-Type' => 'image/png'])]);

        $image = $this->loader()->load('https://images.example.com/cover.png');
        $this->assertSame([20, 10, 'image/png'], [$image->width, $image->height, $image->mime]);
        $this->loader()->load('https://eu.cdn.example.net/a.png');

        $this->assertRefused('https://evil.test/a.png', ImageNotAllowed::class, "isn't in social-cards.images.remote.hosts");
        $this->assertRefused('https://cdn.example.net.evil.test/a.png', ImageNotAllowed::class);
        $this->assertRefused('https://example.net/a.png', ImageNotAllowed::class);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://images.example.com/cover.png');
    }

    public function test_listed_hosts_that_resolve_to_private_addresses_are_refused(): void
    {
        $this->allowRemote(['images.example.com']);
        Http::fake();

        foreach (['127.0.0.1', '10.0.0.5', '172.16.3.4', '192.168.1.10', '169.254.169.254', '100.64.0.1', '0.0.0.0', '::1', 'fd00::1', 'fe80::1', '::ffff:127.0.0.1'] as $address) {
            $this->dns->records = ['images.example.com' => [$address]];
            $this->assertRefused('https://images.example.com/a.png', ImageNotAllowed::class, 'private or reserved');
        }

        // One bad address among good ones is enough to refuse.
        $this->dns->records = ['images.example.com' => ['93.184.216.34', '127.0.0.1']];
        $this->assertRefused('https://images.example.com/a.png', ImageNotAllowed::class);

        Http::assertNothingSent();
    }

    public function test_ip_literals_ports_and_credentials_are_checked(): void
    {
        $this->allowRemote(['169.254.169.254', '127.0.0.1', '[::1]', 'images.example.com']);
        Http::fake();

        $this->assertRefused('http://169.254.169.254/latest/meta-data/', ImageNotAllowed::class, 'private');
        $this->assertRefused('http://127.0.0.1/a.png', ImageNotAllowed::class);
        $this->assertRefused('http://[::1]/a.png', ImageNotAllowed::class);
        $this->assertRefused('https://images.example.com:6379/a.png', ImageNotAllowed::class, 'ports 80 and 443');
        $this->assertRefused('https://user:pass@images.example.com/a.png', ImageNotAllowed::class);

        Http::assertNothingSent();
    }

    public function test_redirects_errors_and_non_images_are_not_used(): void
    {
        $this->allowRemote(['images.example.com']);
        $this->dns->records = ['images.example.com' => ['93.184.216.34']];

        Http::fake(['images.example.com/redirect.png' => Http::response('', 302, ['Location' => 'http://169.254.169.254/']), 'images.example.com/missing.png' => Http::response('', 404), 'images.example.com/page.png' => Http::response('<html></html>')]);

        $this->assertRefused('https://images.example.com/redirect.png', InvalidImage::class, 'redirects are not followed');
        $this->assertRefused('https://images.example.com/missing.png', InvalidImage::class, '404');
        $this->assertRefused('https://images.example.com/page.png', InvalidImage::class, "isn't a PNG, JPEG, GIF or WebP");
    }

    public function test_other_schemes_are_refused(): void
    {
        foreach (['file:///etc/passwd', 'phar://x.phar/a.png', 'data:image/png;base64,AAAA', 'ftp://example.com/a.png', 'gopher://127.0.0.1:6379/_x', 'php://filter/resource=/etc/passwd'] as $source) {
            $this->assertRefused($source, ImageNotAllowed::class);
        }
    }

    public function test_local_files_must_be_inside_the_allowed_folders(): void
    {
        config(['social-cards.images.roots' => [$this->fixture('')]]);

        $this->assertSame(400, $this->loader()->load($this->fixture('photo-small.jpg'))->width);
        $this->assertRefused('/etc/passwd', ImageNotAllowed::class, 'outside the folders');
        $this->assertRefused($this->fixture('../TestCase.php'), ImageNotAllowed::class);
        $this->assertRefused($this->fixture('../../composer.json'), ImageNotAllowed::class);
        $this->assertRefused('images/does-not-exist.png', InvalidImage::class, "doesn't exist");
    }

    public function test_paths_and_urls_on_this_app_are_read_from_public(): void
    {
        $file = public_path('social-cards-test.png');
        file_put_contents($file, $this->png());
        Http::fake();

        try {
            $this->assertSame(20, $this->loader()->load('social-cards-test.png')->width);
            $this->assertSame(20, $this->loader()->load('/social-cards-test.png')->width);
            $this->assertSame(20, $this->loader()->load('https://example.test/social-cards-test.png')->width);
            $this->assertRefused('https://example.test/../../composer.json', ImageNotAllowed::class, 'Remote images are off');
        } finally {
            unlink($file);
        }

        Http::assertNothingSent();
    }

    public function test_size_and_pixel_limits(): void
    {
        config(['social-cards.images.roots' => [$this->fixture('')]]);

        config(['social-cards.images.max_bytes' => 1000]);
        $this->assertRefused($this->fixture('photo-small.jpg'), InvalidImage::class, 'larger than');

        config(['social-cards.images.max_bytes' => 5_000_000, 'social-cards.images.max_pixels' => 50_000]);
        $this->assertRefused($this->fixture('photo-small.jpg'), InvalidImage::class, 'more pixels');

        config(['social-cards.images.max_pixels' => 25_000_000]);
        $this->assertRefused($this->fixture('not-an-image.png'), InvalidImage::class, "isn't a PNG");
    }

    public function test_the_configured_logo_can_live_anywhere_on_disk(): void
    {
        config(['social-cards.images.roots' => []]);

        $this->assertSame(256, $this->loader()->load($this->fixture('logo.png'), trusted: true)->width);
        $this->assertRefused($this->fixture('logo.png'), ImageNotAllowed::class);
    }

    public function test_an_image_gd_could_not_decode_within_memory_limit_is_refused(): void
    {
        // Only the header is read before decoding, so a 4000×4000 header is enough.
        $path = tempnam(sys_get_temp_dir(), 'card').'.png';
        file_put_contents($path, "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NN', 4000, 4000)."\x08\x06\x00\x00\x00".str_repeat("\x00", 8));
        $limit = (string) ini_get('memory_limit');

        try {
            ini_set('memory_limit', (string) (memory_get_usage() + 32 * 1024 * 1024));

            try {
                $this->loader()->load($path, trusted: true);
                $this->fail('The image should be refused.');
            } catch (InvalidImage $e) {
                $this->assertStringContainsString('4000×4000: decoding it needs about 77 MB', $e->getMessage());
                $this->assertStringContainsString('memory_limit', $e->getMessage());
            }

            config(['social-cards.driver' => 'imagick']);
            $this->assertSame(4000, $this->loader()->load($path, trusted: true)->width, 'Imagick keeps pixels outside PHP\'s limit.');
        } finally {
            ini_set('memory_limit', $limit);
            @unlink($path);
        }
    }

    /** @param  list<string>  $hosts */
    private function allowRemote(array $hosts): void
    {
        config(['social-cards.images.remote.enabled' => true, 'social-cards.images.remote.hosts' => $hosts]);
    }

    /** @param  class-string<Throwable>  $exception */
    private function assertRefused(string $source, string $exception, ?string $message = null): void
    {
        try {
            $this->loader()->load($source);
        } catch (Throwable $e) {
            $this->assertInstanceOf($exception, $e, "{$source}: ".$e->getMessage());

            if ($message !== null) {
                $this->assertStringContainsString($message, $e->getMessage());
            }

            return;
        }

        $this->fail("{$source} should have been refused.");
    }

    private function loader(): ImageLoader
    {
        return $this->app->make(ImageLoader::class);
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(20, 10);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
