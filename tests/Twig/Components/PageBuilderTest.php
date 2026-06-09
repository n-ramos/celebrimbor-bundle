<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Tests\Twig\Components;

use NRamos\CelebrimborBundle\Enum\PageBuilderFormat;
use NRamos\CelebrimborBundle\Twig\Components\PageBuilder;
use PHPUnit\Framework\TestCase;

final class PageBuilderTest extends TestCase
{
    public function testNullDocumentProducesEmptyValue(): void
    {
        $component = new PageBuilder();

        self::assertSame('', $component->valueJson());
        self::assertSame('portable', $component->resolvedFormat());
    }

    public function testPortableDocumentIsEmittedAsList(): void
    {
        $component = new PageBuilder();
        $component->document = [
            5 => ['_name' => 'hero', 'title' => 'Hi'],
        ];

        self::assertSame('[{"_name":"hero","title":"Hi"}]', $component->valueJson());
    }

    public function testFullDocumentIsEmittedAsObject(): void
    {
        $component = new PageBuilder();
        $component->format = PageBuilderFormat::Document;
        $component->document = ['version' => '1.0.0', 'blocks' => []];

        self::assertSame('document', $component->resolvedFormat());
        self::assertSame('{"version":"1.0.0","blocks":[]}', $component->valueJson());
    }

    public function testFormatAcceptsString(): void
    {
        $component = new PageBuilder();
        $component->format = 'document';

        self::assertSame('document', $component->resolvedFormat());
    }
}
