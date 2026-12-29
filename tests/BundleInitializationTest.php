<?php

namespace Hboie\JasperReportBundle\Tests;

use Hboie\JasperReportBundle\Factory;
use Hboie\JasperReportBundle\ImportExportService;
use Hboie\JasperReportBundle\ReportService;
use Hboie\JasperReportBundle\RepositoryService;
use Jaspersoft\Client\Client;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Functional tests for the bundle wiring. These tests boot a minimal Symfony
 * kernel but do NOT connect to a JasperReports Server (the client is created
 * lazily), so they can run anywhere.
 */
class BundleInitializationTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testContainerBootsAndProvidesServices(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $this->assertTrue($container->has('jasperreport.factory'));
        $this->assertInstanceOf(Factory::class, $container->get('jasperreport.factory'));

        // Creating the client only builds the object graph - no connection yet
        $this->assertInstanceOf(Client::class, $container->get('jasperreport.client'));

        $this->assertInstanceOf(ReportService::class, $container->get('jasperreport.reportservice'));
        $this->assertInstanceOf(RepositoryService::class, $container->get('jasperreport.repositoryservice'));
        $this->assertInstanceOf(ImportExportService::class, $container->get('jasperreport.importexportservice'));
    }

    public function testAutowiringAliasesAreAvailable(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $this->assertInstanceOf(ReportService::class, $container->get(ReportService::class));
        $this->assertInstanceOf(RepositoryService::class, $container->get(RepositoryService::class));
        $this->assertInstanceOf(ImportExportService::class, $container->get(ImportExportService::class));
        $this->assertInstanceOf(Client::class, $container->get(Client::class));
    }

    public function testConsoleCommandsAreRegistered(): void
    {
        self::bootKernel();
        $application = new Application(self::$kernel);

        $this->assertTrue($application->has('jasper:repository:search'));
        $this->assertTrue($application->has('jasper:export:resource'));
        $this->assertTrue($application->has('jasper:import:resource'));
    }
}
