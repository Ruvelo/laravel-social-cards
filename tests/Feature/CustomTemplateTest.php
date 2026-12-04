<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Feature;

use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Exceptions\UnknownTemplate;
use Ruvelo\SocialCards\SocialCards;
use Ruvelo\SocialCards\Templates\SimpleTemplate;
use Ruvelo\SocialCards\Tests\Fixtures\SolidTemplate;
use Ruvelo\SocialCards\Tests\TestCase;
use stdClass;

class CustomTemplateTest extends TestCase
{
    public function test_an_app_can_register_its_own_template(): void
    {
        SocialCards::template('solid', SolidTemplate::class);

        $png = SocialCards::render(Card::make('Mine', template: 'solid', data: ['color' => '#00ff00']));

        $this->assertPng($png);
        $this->assertSame('#00ff00', $this->pixel($png, 1100, 600));
        $this->assertArrayHasKey('solid', SocialCards::templates());
    }

    public function test_templates_can_be_registered_in_config_and_be_the_default(): void
    {
        config(['social-cards.templates' => ['solid' => SolidTemplate::class], 'social-cards.template' => 'solid']);

        $this->assertSame('#ff0000', $this->pixel(SocialCards::render(Card::make('Default')), 1100, 600));

        $this->get(SocialCards::url(Card::make('Served')))->assertOk();
    }

    public function test_an_instance_works_and_built_ins_can_be_replaced(): void
    {
        SocialCards::template('simple', new SolidTemplate);

        $this->assertSame('#ff0000', $this->pixel(SocialCards::render(Card::make('Replaced')), 1100, 600));
    }

    public function test_unknown_templates_are_explained(): void
    {
        $this->expectException(UnknownTemplate::class);
        $this->expectExceptionMessage('no social card template called "poster"');

        SocialCards::url(Card::make('Nope', template: 'poster'));
    }

    public function test_a_class_must_implement_the_contract(): void
    {
        $this->expectException(UnknownTemplate::class);

        SocialCards::template('bad', stdClass::class);
    }

    public function test_the_built_in_templates_are_listed(): void
    {
        $this->assertSame(SimpleTemplate::class, SocialCards::templates()['simple']);
        $this->assertSame(['simple', 'image', 'split'], array_keys(SocialCards::templates()));
    }
}
