<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Ruvelo\SocialCards\Tests\TestCase;

/**
 * Laravel Boost picks up third-party guidelines from
 * resources/boost/guidelines/core.blade.php and renders them with Blade.
 */
class BoostGuidelinesTest extends TestCase
{
    private const string PATH = __DIR__.'/../../resources/boost/guidelines/core.blade.php';

    public function test_the_guidelines_are_where_boost_looks(): void
    {
        $this->assertFileExists(self::PATH);
        $this->assertStringStartsWith('@verbatim', $this->source());
        $this->assertStringEndsWith('@endverbatim', trim($this->source()));
    }

    public function test_the_guidelines_are_static_blade(): void
    {
        $this->assertStringNotContainsString('<?php', Blade::compileString($this->source()));

        $rendered = Blade::render($this->source());

        $this->assertStringStartsWith('## Laravel Social Cards (ruvelo/laravel-social-cards)', trim($rendered));
        $this->assertStringContainsString('<x-social-cards::meta :title="$post->title" :description="$post->excerpt" />', $rendered);
        $this->assertSame(substr_count($rendered, '<code-snippet '), substr_count($rendered, '</code-snippet>'));
        $this->assertLessThan(1200, str_word_count($rendered), 'Guidelines are loaded up front: keep them short.');
    }

    public function test_the_classes_and_namespaces_it_names_exist(): void
    {
        preg_match_all('/Ruvelo\\\\SocialCards\\\\[A-Za-z\\\\]+/', $this->source(), $matches);

        $this->assertNotEmpty($matches[0]);

        foreach (array_unique($matches[0]) as $class) {
            $namespace = __DIR__.'/../../src/'.str_replace('\\', '/', substr($class, strlen('Ruvelo\\SocialCards\\')));

            $this->assertTrue(class_exists($class) || interface_exists($class) || trait_exists($class) || is_dir($namespace), "{$class} doesn't exist.");
        }
    }

    public function test_the_config_keys_it_names_exist(): void
    {
        preg_match_all('/`(social-cards\.[a-z_.]+)`/', $this->source(), $matches);

        $this->assertNotEmpty($matches[1]);

        foreach (array_unique($matches[1]) as $key) {
            $this->assertTrue(config()->has($key), "config('{$key}') doesn't exist.");
        }
    }

    private function source(): string
    {
        return (string) file_get_contents(self::PATH);
    }
}
