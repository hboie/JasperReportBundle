<?php

namespace Hboie\JasperReportBundle\Tests;

use Hboie\JasperReportBundle\HboieJasperReportBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;

/**
 * Minimal kernel used to boot the bundle in the test suite.
 */
class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new HboieJasperReportBundle(),
        ];
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test-secret',
            'test' => true,
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
        ]);

        $container->extension('hboie_jasper_report', [
            'host' => $_ENV['JASPER_HOST'] ?? 'http://localhost:8080/jasperserver',
            'username' => $_ENV['JASPER_USER'] ?? 'jasperadmin',
            'password' => $_ENV['JASPER_PASSWORD'] ?? 'jasperadmin',
        ]);
    }

    protected function build(ContainerBuilder $container): void
    {
        // The bundle services are private; unused private services would be
        // removed during container compilation. Make them public so the tests
        // can fetch every one of them from the test container.
        $container->addCompilerPass(new class implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                $ids = [
                    'jasperreport.factory',
                    'jasperreport.client',
                    'jasperreport.reportservice',
                    'jasperreport.importexportservice',
                    'jasperreport.repositoryservice',
                ];
                foreach ($ids as $id) {
                    if ($container->hasDefinition($id)) {
                        $container->getDefinition($id)->setPublic(true);
                    }
                }
                foreach ($container->getAliases() as $alias) {
                    if (in_array((string) $alias, $ids, true)) {
                        $alias->setPublic(true);
                    }
                }
            }
        });
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/hboie_jasper_bundle_tests/cache/' . $this->environment;
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/hboie_jasper_bundle_tests/log';
    }
}
