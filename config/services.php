<?php

declare(strict_types=1);

use NRamos\CelebrimborBundle\Form\PageBuilderType;
use NRamos\CelebrimborBundle\Rendering\CelebrimborRenderer;
use NRamos\CelebrimborBundle\Validator\ValidPageDocumentValidator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(CelebrimborRenderer::class)
        ->args([
            service('twig'),
            param('celebrimbor.blocks_template_prefix'),
            param('celebrimbor.render_missing_comment'),
        ]);

    // Autoconfigured as a form.type via the FormTypeInterface it implements.
    $services->set(PageBuilderType::class);

    // Autoconfigured as a validator.constraint_validator via ConstraintValidator.
    $services->set(ValidPageDocumentValidator::class);
};
