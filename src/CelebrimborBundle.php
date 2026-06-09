<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle;

use NRamos\CelebrimborBundle\Twig\Components\PageBuilder;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class CelebrimborBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        // @phpstan-ignore-next-line — fluent node builder
        $definition->rootNode()
            ->children()
                ->enumNode('default_format')
                    ->values(['portable', 'document'])
                    ->defaultValue('portable')
                    ->info('Default serialization format for the PageBuilderType field.')
                ->end()
                ->scalarNode('blocks_template_prefix')
                    ->defaultValue('blocks')
                    ->info('Twig path prefix for per-block preview templates: <prefix>/<block>.html.twig.')
                ->end()
                ->booleanNode('render_missing_comment')
                    ->defaultFalse()
                    ->info('Emit an HTML comment when a block has no matching template (instead of nothing).')
                ->end()
            ->end();
    }

    /**
     * @param array{default_format: string, blocks_template_prefix: string, render_missing_comment: bool} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->setParameter('celebrimbor.default_format', $config['default_format']);
        $builder->setParameter('celebrimbor.blocks_template_prefix', $config['blocks_template_prefix']);
        $builder->setParameter('celebrimbor.render_missing_comment', $config['render_missing_comment']);

        $container->import(\dirname(__DIR__).'/config/services.php');

        // The Twig component is optional: only wire it when symfony/ux-twig-component
        // is installed, so the bundle stays usable without that dependency.
        if (class_exists(\Symfony\UX\TwigComponent\Attribute\AsTwigComponent::class)) {
            $builder->autowire(PageBuilder::class)->setAutoconfigured(true);
        }
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var array<string, string> $bundles */
        $bundles = $builder->getParameter('kernel.bundles');

        if (!isset($bundles['TwigBundle'])) {
            return;
        }

        $container->extension('twig', [
            'paths' => [
                \dirname(__DIR__).'/templates' => 'Celebrimbor',
            ],
            'form_themes' => [
                '@Celebrimbor/form/celebrimbor_form_theme.html.twig',
            ],
        ]);
    }
}
