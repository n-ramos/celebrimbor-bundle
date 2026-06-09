<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Tests\Form;

use NRamos\CelebrimborBundle\Enum\PageBuilderFormat;
use NRamos\CelebrimborBundle\Form\PageBuilderType;
use Symfony\Component\Form\Test\TypeTestCase;

final class PageBuilderTypeTest extends TypeTestCase
{
    public function testModelArrayIsTransformedToJsonForTheView(): void
    {
        $form = $this->factory->create(PageBuilderType::class, [
            ['_name' => 'hero', 'title' => 'Hi'],
        ]);

        self::assertSame('[{"_name":"hero","title":"Hi"}]', $form->getViewData());
        self::assertSame('portable', $form->createView()->vars['format']);
    }

    public function testSubmittedJsonStringIsDecodedToArray(): void
    {
        $form = $this->factory->create(PageBuilderType::class);
        $form->submit('[{"_name":"hero","title":"Edited"}]');

        self::assertTrue($form->isSynchronized());
        self::assertSame([['_name' => 'hero', 'title' => 'Edited']], $form->getData());
    }

    public function testEmptySubmissionBecomesNull(): void
    {
        $form = $this->factory->create(PageBuilderType::class);
        $form->submit('');

        self::assertNull($form->getData());
    }

    public function testDocumentFormatOptionIsExposed(): void
    {
        $view = $this->factory
            ->create(PageBuilderType::class, null, ['format' => PageBuilderFormat::Document])
            ->createView();

        self::assertSame('document', $view->vars['format']);
    }

    public function testPreviewUrlOptionIsExposed(): void
    {
        $view = $this->factory
            ->create(PageBuilderType::class, null, ['preview_url' => '/preview/1'])
            ->createView();

        self::assertSame('/preview/1', $view->vars['preview_url']);
    }
}
