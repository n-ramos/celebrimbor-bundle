<?php

declare(strict_types=1);

namespace NRamos\CelebrimborBundle\Tests\Functional;

use NRamos\CelebrimborBundle\CelebrimborBundle;
use NRamos\CelebrimborBundle\Form\PageBuilderType;
use NRamos\CelebrimborBundle\Rendering\CelebrimborRenderer;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Twig\Environment;

final class BundleBootTest extends TestCase
{
    protected function tearDown(): void
    {
        // Booting a Symfony kernel registers a global exception handler;
        // restore it so PHPUnit's strict risky-test check stays happy.
        restore_exception_handler();
    }

    private function boot(): KernelInterface
    {
        $kernel = new class('test', true) extends Kernel {
            use MicroKernelTrait;

            public function registerBundles(): iterable
            {
                yield new FrameworkBundle();
                yield new TwigBundle();
                yield new CelebrimborBundle();
            }

            protected function configureContainer(ContainerConfigurator $container): void
            {
                $container->extension('framework', [
                    'test' => true,
                    'secret' => 'test',
                    'http_method_override' => false,
                    'handle_all_throwables' => true,
                    'php_errors' => ['log' => false, 'throw' => false],
                ]);
                $container->extension('celebrimbor', [
                    'blocks_template_prefix' => 'blocks',
                ]);
                // Expose (as public aliases) the services we assert on.
                $services = $container->services();
                $services->alias('test.renderer_alias', CelebrimborRenderer::class)->public();
                $services->alias('test.twig', 'twig')->public();
                $services->alias('test.form_factory', 'form.factory')->public();
            }

            protected function configureRoutes(RoutingConfigurator $routes): void
            {
            }

            public function getCacheDir(): string
            {
                return sys_get_temp_dir().'/celebrimbor_bundle_test/cache';
            }

            public function getLogDir(): string
            {
                return sys_get_temp_dir().'/celebrimbor_bundle_test/log';
            }
        };

        $kernel->boot();

        return $kernel;
    }

    public function testContainerCompilesAndCoreServicesAreWired(): void
    {
        $kernel = $this->boot();
        $container = $kernel->getContainer();

        self::assertInstanceOf(CelebrimborRenderer::class, $container->get('test.renderer_alias'));
        self::assertInstanceOf(Environment::class, $container->get('test.twig'));

        // The form type is autoconfigured as a form.type and resolvable.
        $factory = $container->get('test.form_factory');
        self::assertInstanceOf(FormFactoryInterface::class, $factory);
        $view = $factory->create(PageBuilderType::class)->createView();
        self::assertSame('portable', $view->vars['format']);

        $kernel->shutdown();
    }

    public function testBundleTemplateNamespaceIsRegistered(): void
    {
        $kernel = $this->boot();
        /** @var Environment $twig */
        $twig = $kernel->getContainer()->get('test.twig');

        self::assertTrue(
            $twig->getLoader()->exists('@Celebrimbor/form/celebrimbor_form_theme.html.twig'),
            'The bundle should register its templates/ directory under the @Celebrimbor namespace.',
        );

        $kernel->shutdown();
    }
}
