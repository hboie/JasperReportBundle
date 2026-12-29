<?php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use Hboie\JasperReportBundle\Factory;
use Hboie\JasperReportBundle\ImportExportService;
use Hboie\JasperReportBundle\ReportService;
use Hboie\JasperReportBundle\RepositoryService;
use Hboie\JasperReportBundle\Command\ExportResourceCommand;
use Hboie\JasperReportBundle\Command\ImportResourceCommand;
use Hboie\JasperReportBundle\Command\SearchRepositoryCommand;
use Jaspersoft\Client\Client;

use function Symfony\Component\DependencyInjection\Loader\Configurator\abstract_arg;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    // The factory holds the bundle configuration and lazily creates the
    // Jaspersoft client; the config argument is set by the bundle extension.
    $services->set('jasperreport.factory', Factory::class)
        ->args([abstract_arg('bundle configuration')]);
    $services->alias(Factory::class, 'jasperreport.factory');

    $services->set('jasperreport.client', Client::class)
        ->factory([service('jasperreport.factory'), 'getClient']);
    $services->alias(Client::class, 'jasperreport.client');

    $services->set('jasperreport.reportservice', ReportService::class)
        ->factory([service('jasperreport.factory'), 'getReportService']);
    $services->alias(ReportService::class, 'jasperreport.reportservice');

    $services->set('jasperreport.importexportservice', ImportExportService::class)
        ->factory([service('jasperreport.factory'), 'getImportExportService']);
    $services->alias(ImportExportService::class, 'jasperreport.importexportservice');

    $services->set('jasperreport.repositoryservice', RepositoryService::class)
        ->factory([service('jasperreport.factory'), 'getRepositoryService']);
    $services->alias(RepositoryService::class, 'jasperreport.repositoryservice');

    $services->set(SearchRepositoryCommand::class)
        ->args([service('jasperreport.repositoryservice')])
        ->tag('console.command');

    $services->set(ExportResourceCommand::class)
        ->args([service('jasperreport.importexportservice')])
        ->tag('console.command');

    $services->set(ImportResourceCommand::class)
        ->args([service('jasperreport.importexportservice')])
        ->tag('console.command');
};
