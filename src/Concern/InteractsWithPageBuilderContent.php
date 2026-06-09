<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Concern;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use NRamos\CelebrimborBundle\Enum\PageBuilderFormat;

/**
 * Default implementation of {@see \NRamos\CelebrimborBundle\Contract\HasPageBuilderContent}.
 *
 * Maps a nullable JSON `document` column on the entity and stores the editor
 * payload raw. Override {@see pageBuilderFormat()} to switch to the full
 * PageDocument format. If you need a different column name or mapping, implement
 * the interface yourself instead of using this trait.
 */
trait InteractsWithPageBuilderContent
{
    /**
     * @var array<array-key, mixed>|null
     */
    #[ORM\Column(name: 'document', type: Types::JSON, nullable: true)]
    protected ?array $document = null;

    /**
     * @return array<array-key, mixed>|null
     */
    public function pageBuilderDocument(): ?array
    {
        return $this->document;
    }

    /**
     * @param array<array-key, mixed>|null $document
     */
    public function storePageBuilderDocument(?array $document): void
    {
        $this->document = $document;
    }

    public function pageBuilderFormat(): PageBuilderFormat
    {
        return PageBuilderFormat::Portable;
    }
}
