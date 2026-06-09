<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Exception;

use NRamos\CelebrimborBundle\Concern\InteractsWithPageBuilderContent;
use NRamos\CelebrimborBundle\Contract\HasPageBuilderContent;

final class MissingPageBuilderContract extends \LogicException
{
    public static function for(string $class): self
    {
        return new self(sprintf(
            'Class [%s] must implement %s. Add the interface and use the %s trait for a default implementation.',
            $class,
            HasPageBuilderContent::class,
            InteractsWithPageBuilderContent::class,
        ));
    }
}
