<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Tests\Validator;

use NRamos\CelebrimborBundle\Enum\PageBuilderFormat;
use NRamos\CelebrimborBundle\Validator\ValidPageDocument;
use NRamos\CelebrimborBundle\Validator\ValidPageDocumentValidator;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

final class ValidPageDocumentValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): ConstraintValidatorInterface
    {
        return new ValidPageDocumentValidator();
    }

    public function testNullIsValid(): void
    {
        $this->validator->validate(null, new ValidPageDocument());
        $this->assertNoViolation();
    }

    public function testEmptyPortableListIsValid(): void
    {
        $this->validator->validate([], new ValidPageDocument());
        $this->assertNoViolation();
    }

    public function testValidPortableList(): void
    {
        $this->validator->validate(
            [['_name' => 'hero', 'title' => 'Hi'], ['type' => 'faq']],
            new ValidPageDocument(),
        );
        $this->assertNoViolation();
    }

    public function testValidFullDocument(): void
    {
        $this->validator->validate(
            ['version' => '1.0.0', 'blocks' => []],
            new ValidPageDocument(format: PageBuilderFormat::Document),
        );
        $this->assertNoViolation();
    }

    public function testNonArrayScalarRaisesViolation(): void
    {
        $constraint = new ValidPageDocument();
        $this->validator->validate('not-an-array', $constraint);

        $this->buildViolation($constraint->notArrayMessage)->assertRaised();
    }

    public function testPortableBlockWithoutDiscriminatorIsInvalid(): void
    {
        $constraint = new ValidPageDocument();
        $this->validator->validate([['title' => 'no name or type']], $constraint);

        $this->buildViolation($constraint->invalidStructureMessage)
            ->setParameter('{{ format }}', 'portable')
            ->assertRaised();
    }

    public function testAssociativeArrayIsInvalidForPortable(): void
    {
        $constraint = new ValidPageDocument();
        $this->validator->validate(['blocks' => []], $constraint);

        $this->buildViolation($constraint->invalidStructureMessage)
            ->setParameter('{{ format }}', 'portable')
            ->assertRaised();
    }

    public function testDocumentWithoutBlocksIsInvalid(): void
    {
        $constraint = new ValidPageDocument(format: PageBuilderFormat::Document);
        $this->validator->validate(['version' => '1.0.0'], $constraint);

        $this->buildViolation($constraint->invalidStructureMessage)
            ->setParameter('{{ format }}', 'document')
            ->assertRaised();
    }

    public function testTooLargeDocumentRaisesViolation(): void
    {
        $constraint = new ValidPageDocument(maxBytes: 10);
        $this->validator->validate([['_name' => 'hero', 'title' => 'way too long for ten bytes']], $constraint);

        $this->buildViolation($constraint->tooLargeMessage)
            ->setParameter('{{ size }}', (string) strlen((string) json_encode([['_name' => 'hero', 'title' => 'way too long for ten bytes']])))
            ->setParameter('{{ limit }}', '10')
            ->assertRaised();
    }
}
