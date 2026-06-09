<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Contract;

use NRamos\CelebrimborBundle\Enum\PageBuilderFormat;

/**
 * Contract a Doctrine entity must satisfy to be edited and previewed through
 * the Celebrimbor page builder. Use {@see \NRamos\CelebrimborBundle\Concern\InteractsWithPageBuilderContent}
 * for a ready-made implementation that maps the `document` column.
 */
interface HasPageBuilderContent
{
    /**
     * The stored document, as a raw associative array (PageDocument) or a list
     * of portable blocks, or null when never edited.
     *
     * @return array<array-key, mixed>|null
     */
    public function pageBuilderDocument(): ?array;

    /**
     * Persist the document coming back from the editor. Implementations should
     * store it as-is (no destructive transformation).
     *
     * @param array<array-key, mixed>|null $document
     */
    public function storePageBuilderDocument(?array $document): void;

    /**
     * Which serialization format this entity stores. Drives the editor field
     * and the way the document is interpreted on preview.
     */
    public function pageBuilderFormat(): PageBuilderFormat;
}
