<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Validator;

use NRamos\CelebrimborBundle\Enum\PageBuilderFormat;
use Symfony\Component\Validator\Constraint;

/**
 * Lightweight guardrails for a stored page-builder document. It deliberately
 * does NOT understand the full block grammar (blocks live in TypeScript); it
 * only enforces structural sanity so a malformed payload never reaches storage.
 *
 * Usage on the entity property (or the form field):
 *
 * ```php
 * #[ValidPageDocument(format: PageBuilderFormat::Portable, maxBytes: 524288)]
 * protected ?array $document = null;
 * ```
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class ValidPageDocument extends Constraint
{
    public string $notArrayMessage = 'The page-builder document must be a JSON array or object.';
    public string $tooLargeMessage = 'The page-builder document is too large ({{ size }} bytes, max {{ limit }}).';
    public string $invalidStructureMessage = 'The page-builder document structure is invalid for the {{ format }} format.';

    public PageBuilderFormat $format;

    /**
     * @param array<string, mixed>|null $options
     */
    public function __construct(
        PageBuilderFormat|string $format = PageBuilderFormat::Portable,
        public int $maxBytes = 1_048_576,
        ?array $options = null,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct($options ?? [], $groups, $payload);

        $this->format = $format instanceof PageBuilderFormat ? $format : PageBuilderFormat::from($format);
    }
}
