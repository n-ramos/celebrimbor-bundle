<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Tests\Rendering;

use NRamos\CelebrimborBundle\Rendering\CelebrimborRenderer;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class CelebrimborRendererTest extends TestCase
{
    private function renderer(array $templates, bool $missingComment = false): CelebrimborRenderer
    {
        $twig = new Environment(new ArrayLoader($templates));

        return new CelebrimborRenderer($twig, 'blocks', $missingComment);
    }

    public function testRendersPortableBlocksWithFieldsSpread(): void
    {
        $renderer = $this->renderer([
            'blocks/hero.html.twig' => '<h1>{{ title }}</h1>',
        ]);

        $html = (string) $renderer->render([
            ['_name' => 'hero', 'title' => 'Build visually'],
        ]);

        self::assertSame('<h1>Build visually</h1>', $html);
    }

    public function testRendersFullPageDocumentBlocks(): void
    {
        $renderer = $this->renderer([
            'blocks/hero.html.twig' => '<h1>{{ fields.title }}</h1>',
        ]);

        $html = (string) $renderer->render([
            'version' => '1.0.0',
            'blocks' => [
                ['id' => 'h1', 'type' => 'hero', 'content' => ['title' => 'Hi']],
            ],
        ]);

        self::assertSame('<h1>Hi</h1>', $html);
    }

    public function testRendersChildrenRecursively(): void
    {
        $renderer = $this->renderer([
            'blocks/section.html.twig' => '<section>{{ children }}</section>',
            'blocks/text.html.twig' => '<p>{{ body }}</p>',
        ]);

        $html = (string) $renderer->render([
            [
                '_name' => 'section',
                '_children' => [
                    ['_name' => 'text', 'body' => 'Nested'],
                ],
            ],
        ]);

        self::assertSame('<section><p>Nested</p></section>', $html);
    }

    public function testSkipsInvisibleBlocks(): void
    {
        $renderer = $this->renderer([
            'blocks/hero.html.twig' => '<h1>{{ title }}</h1>',
        ]);

        $html = (string) $renderer->render([
            ['_name' => 'hero', 'title' => 'Hidden', '_visible' => false],
        ]);

        self::assertSame('', $html);
    }

    public function testMissingTemplateIsSilentByDefault(): void
    {
        $renderer = $this->renderer([]);

        self::assertSame('', (string) $renderer->render([['_name' => 'unknown']]));
    }

    public function testMissingTemplateCommentWhenEnabled(): void
    {
        $renderer = $this->renderer([], missingComment: true);

        $html = (string) $renderer->render([['_name' => 'ghost']]);

        self::assertStringContainsString('missing template [blocks/ghost.html.twig]', $html);
    }

    public function testAcceptsJsonStringDocument(): void
    {
        $renderer = $this->renderer([
            'blocks/hero.html.twig' => '<h1>{{ title }}</h1>',
        ]);

        $html = (string) $renderer->render('[{"_name":"hero","title":"From JSON"}]');

        self::assertSame('<h1>From JSON</h1>', $html);
    }

    public function testNullDocumentRendersNothing(): void
    {
        self::assertSame('', (string) $this->renderer([])->render(null));
    }
}
