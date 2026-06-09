<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Rendering;

use Twig\Environment;
use Twig\Markup;

/**
 * Renders a stored page-builder document to HTML using one Twig template per
 * block type, resolved as `<prefix>/<block-name>.html.twig` (e.g.
 * `blocks/hero.html.twig`). Mirrors the Laravel/Filament `CelebrimborRenderer`
 * so blocks render the same way across both stacks.
 *
 * Each block template receives:
 * - the block fields, spread at the top level for convenience, and as `fields`
 * - `settings`  — the block `_settings`
 * - `children`  — pre-rendered child HTML (a {@see Markup})
 * - `block`     — the normalized block array
 *
 * This is the "preview service" a host controller calls. It accepts either
 * format (portable block list or full PageDocument) transparently.
 */
final class CelebrimborRenderer
{
    public function __construct(
        private readonly Environment $twig,
        private readonly string $templatePrefix = 'blocks',
        private readonly bool $renderMissingComment = false,
    ) {
    }

    /**
     * @param array<array-key, mixed>|string|null $document
     * @param array<string, mixed>                $context
     */
    public function render(array|string|null $document, array $context = []): Markup
    {
        $html = '';
        foreach ($this->normalizeBlocks($document) as $block) {
            $html .= $this->renderBlock($block, $context);
        }

        return new Markup($html, 'UTF-8');
    }

    /**
     * @param array<string, mixed> $block
     * @param array<string, mixed> $context
     */
    private function renderBlock(array $block, array $context): string
    {
        if ($block['visible'] === false) {
            return '';
        }

        $template = sprintf('%s/%s.html.twig', $this->templatePrefix, $block['name']);

        if (!$this->twig->getLoader()->exists($template)) {
            return $this->renderMissingComment
                ? sprintf('<!-- celebrimbor: missing template [%s] for block [%s] -->', $template, $block['name'])
                : '';
        }

        $children = '';
        foreach ($block['children'] as $child) {
            $children .= $this->renderBlock($child, $context);
        }

        return $this->twig->render($template, array_merge($context, $block['fields'], [
            'fields' => $block['fields'],
            'settings' => $block['settings'],
            'children' => new Markup($children, 'UTF-8'),
            'block' => $block,
        ]));
    }

    /**
     * @param array<array-key, mixed>|string|null $document
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeBlocks(array|string|null $document): array
    {
        if (is_string($document)) {
            $document = json_decode($document, true);
        }

        if (!is_array($document)) {
            return [];
        }

        if (isset($document['blocks']) && is_array($document['blocks'])) {
            $document = $document['blocks'];
        }

        return array_values(array_map(
            fn (array $block): array => $this->normalizeBlock($block),
            array_filter($document, 'is_array'),
        ));
    }

    /**
     * @param array<array-key, mixed> $block
     *
     * @return array<string, mixed>
     */
    private function normalizeBlock(array $block): array
    {
        if (array_key_exists('_name', $block)) {
            $reserved = ['_name', '_id', '_settings', '_visible', '_children'];

            return [
                'name' => (string) $block['_name'],
                'id' => $block['_id'] ?? null,
                'fields' => array_diff_key($block, array_flip($reserved)),
                'settings' => (array) ($block['_settings'] ?? []),
                'children' => $this->normalizeChildren($block['_children'] ?? []),
                'visible' => $block['_visible'] ?? true,
            ];
        }

        return [
            'name' => (string) ($block['type'] ?? 'unknown'),
            'id' => $block['id'] ?? null,
            'fields' => (array) ($block['content'] ?? []),
            'settings' => (array) ($block['settings'] ?? []),
            'children' => $this->normalizeChildren($block['children'] ?? []),
            'visible' => $block['visible'] ?? true,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function normalizeChildren(mixed $children): array
    {
        if (!is_array($children)) {
            return [];
        }

        return array_values(array_map(
            fn (array $child): array => $this->normalizeBlock($child),
            array_filter($children, 'is_array'),
        ));
    }
}
