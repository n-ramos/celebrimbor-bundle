<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Preview;

use NRamos\CelebrimborBundle\Contract\HasPageBuilderContent;
use NRamos\CelebrimborBundle\Rendering\CelebrimborRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Base controller for previewing a {@see HasPageBuilderContent} entity. Extend
 * it in your app and add a route:
 *
 * ```php
 * #[Route('/admin/pages/{id}/preview', name: 'admin_page_preview')]
 * public function __invoke(Page $page): Response
 * {
 *     return $this->renderPreview($page);          // native Twig, per-block templates
 *     // or: return $this->renderJsPreview($page);  // same JS renderer as the editor
 * }
 * ```
 */
abstract class AbstractPreviewController extends AbstractController
{
    public function __construct(
        protected readonly CelebrimborRenderer $renderer,
    ) {
    }

    /**
     * Server-side Twig preview: renders each block via your per-block templates
     * (`<prefix>/<block>.html.twig`). Returns the raw block HTML, or wraps it in
     * `$layout` (which receives a `content` variable) when provided.
     *
     * @param array<string, mixed> $context
     */
    protected function renderPreview(HasPageBuilderContent $entity, array $context = [], ?string $layout = null): Response
    {
        $html = $this->renderer->render($entity->pageBuilderDocument(), $context);

        if ($layout !== null) {
            return $this->render($layout, array_merge($context, ['content' => $html]));
        }

        return new Response((string) $html);
    }

    /**
     * JavaScript preview page: hands the stored document to the same JS renderer
     * the editor uses (via `mountCelebrimborPreview`), for fidelity to production
     * without duplicating block rendering in PHP. Override the template at
     * `templates/bundles/CelebrimborBundle/preview/js_preview.html.twig` to add
     * your AssetMapper entry.
     *
     * @param array<string, mixed> $context
     */
    protected function renderJsPreview(HasPageBuilderContent $entity, array $context = [], string $template = '@Celebrimbor/preview/js_preview.html.twig'): Response
    {
        return $this->render($template, array_merge($context, [
            'document' => $entity->pageBuilderDocument() ?? $entity->pageBuilderFormat()->emptyValue(),
        ]));
    }
}
