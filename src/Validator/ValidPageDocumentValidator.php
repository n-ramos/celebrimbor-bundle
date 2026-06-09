<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Validator;

use NRamos\CelebrimborBundle\Enum\PageBuilderFormat;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class ValidPageDocumentValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidPageDocument) {
            throw new UnexpectedValueException($constraint, ValidPageDocument::class);
        }

        if (null === $value) {
            return;
        }

        if (!is_array($value)) {
            $this->context->buildViolation($constraint->notArrayMessage)->addViolation();

            return;
        }

        $size = strlen((string) json_encode($value));
        if ($size > $constraint->maxBytes) {
            $this->context->buildViolation($constraint->tooLargeMessage)
                ->setParameter('{{ size }}', (string) $size)
                ->setParameter('{{ limit }}', (string) $constraint->maxBytes)
                ->addViolation();

            return;
        }

        if (!$this->hasValidStructure($value, $constraint->format)) {
            $this->context->buildViolation($constraint->invalidStructureMessage)
                ->setParameter('{{ format }}', $constraint->format->value)
                ->addViolation();
        }
    }

    /**
     * @param array<array-key, mixed> $value
     */
    private function hasValidStructure(array $value, PageBuilderFormat $format): bool
    {
        if (PageBuilderFormat::Document === $format) {
            // A full PageDocument: { version: string, blocks: array, ... }.
            return isset($value['blocks']) && is_array($value['blocks']);
        }

        // Portable: a (possibly empty) list of block objects, each carrying a
        // `_name` (portable) or `type` (document-shaped) discriminator.
        if ($value === []) {
            return true;
        }

        if (!array_is_list($value)) {
            return false;
        }

        foreach ($value as $block) {
            if (!is_array($block) || (!isset($block['_name']) && !isset($block['type']))) {
                return false;
            }
        }

        return true;
    }
}
