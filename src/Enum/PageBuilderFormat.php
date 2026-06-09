<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Enum;

/**
 * Serialization format of the stored page-builder document. Mirrors the two
 * formats produced by the Celebrimbor core (and the Laravel/Filament plugin):
 * the flat "portable" block array, or the full PageDocument.
 */
enum PageBuilderFormat: string
{
    case Portable = 'portable';
    case Document = 'document';

    /**
     * Empty value to seed a brand-new document for this format.
     *
     * @return array<string, mixed>|list<mixed>
     */
    public function emptyValue(): array
    {
        return match ($this) {
            self::Portable => [],
            self::Document => [
                'version' => '1.0.0',
                'blocks' => [],
            ],
        };
    }
}
