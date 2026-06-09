<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Twig\Components;

use NRamos\CelebrimborBundle\Enum\PageBuilderFormat;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Twig component to mount the editor outside a Symfony form:
 *
 * ```twig
 * <twig:Celebrimbor:PageBuilder
 *     :document="page.pageBuilderDocument"
 *     name="page[document]"
 *     previewUrl="{{ path('admin_page_preview', { id: page.id }) }}"
 * />
 * ```
 *
 * Requires `symfony/ux-twig-component`. Registered conditionally by the bundle
 * extension only when that package is installed.
 */
#[AsTwigComponent(name: 'Celebrimbor:PageBuilder', template: '@Celebrimbor/components/page_builder.html.twig')]
final class PageBuilder
{
    /** @var array<array-key, mixed>|null */
    public ?array $document = null;

    public ?string $name = null;

    public PageBuilderFormat|string $format = PageBuilderFormat::Portable;

    public ?string $previewUrl = null;

    public string $editorElement = 'my-page-builder';

    public function resolvedFormat(): string
    {
        return ($this->format instanceof PageBuilderFormat ? $this->format : PageBuilderFormat::from($this->format))->value;
    }

    /**
     * JSON the web component reads through its `value` attribute. Portable
     * documents are emitted as a flat list to match the editor's expectation.
     */
    public function valueJson(): string
    {
        if ($this->document === null || $this->document === []) {
            return '';
        }

        $payload = PageBuilderFormat::Portable->value === $this->resolvedFormat()
            ? array_values($this->document)
            : $this->document;

        return json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
