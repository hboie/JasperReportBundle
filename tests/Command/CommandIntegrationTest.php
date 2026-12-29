<?php

namespace Hboie\JasperReportBundle\Tests\Command;

use Hboie\JasperReportBundle\Tests\TestKernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Integration tests for the console commands. They require a running
 * JasperReports Server (see phpunit.xml for the connection settings) and are
 * skipped automatically if the server is not reachable.
 *
 * Do NOT run these against a production server: the import test writes to
 * the repository.
 */
class CommandIntegrationTest extends KernelTestCase
{
    private Application $application;

    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    protected function setUp(): void
    {
        self::bootKernel();

        try {
            static::getContainer()->get('jasperreport.client')->serverInfo();
        } catch (\Throwable $e) {
            $this->markTestSkipped('JasperReports Server not reachable: ' . $e->getMessage());
        }

        $this->application = new Application(self::$kernel);
    }

    public function testSearchCommandListsResources(): void
    {
        $tester = new CommandTester($this->application->find('jasper:repository:search'));
        $exitCode = $tester->execute([]);

        $this->assertSame(0, $exitCode);
        // Output format is "<uri> (<resourceType>)"
        $this->assertMatchesRegularExpression('/^\/.+ \(.+\)/m', $tester->getDisplay());
    }

    public function testExportAndImportRoundTrip(): void
    {
        $filename = sys_get_temp_dir() . '/jasper_bundle_test_export_' . uniqid() . '.zip';

        try {
            // Export the /reports folder (present on a default installation)
            $tester = new CommandTester($this->application->find('jasper:export:resource'));
            $exitCode = $tester->execute([
                'uri' => '/reports',
                'filename' => $filename,
            ]);

            $this->assertSame(0, $exitCode);
            $this->assertFileExists($filename);
            $this->assertStringStartsWith('PK', file_get_contents($filename, false, null, 0, 2),
                'Export file is not a ZIP archive');

            // Re-import the archive (update mode, same server)
            $tester = new CommandTester($this->application->find('jasper:import:resource'));
            $exitCode = $tester->execute([
                'filename' => $filename,
            ]);

            $this->assertSame(0, $exitCode);
        } finally {
            if (file_exists($filename)) {
                unlink($filename);
            }
        }
    }
}
