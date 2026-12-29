<?php

namespace Hboie\JasperReportBundle;

use Jaspersoft\Client\Client;

class Factory
{
    private ?Client $reportClient = null;

    private ?ReportService $reportService = null;

    private ?ImportExportService $importExportService = null;

    private ?RepositoryService $repositoryService = null;

    /**
     * @param array $config bundle configuration (host, username, password, org_id, timeout)
     */
    public function __construct(private array $config)
    {
    }

    /**
     * Lazily creates the Jaspersoft client on first access.
     */
    public function getClient(): Client
    {
        if ($this->reportClient === null) {
            $this->reportClient = new Client(
                $this->config['host'],
                $this->config['username'] ?? null,
                $this->config['password'] ?? null,
                $this->config['org_id'] ?? null
            );

            $timeout = (int) ($this->config['timeout'] ?? 0);
            if ($timeout > 0) {
                $this->reportClient->setRequestTimeout($timeout);
            }
        }

        return $this->reportClient;
    }

    public function getReportService(): ReportService
    {
        if ($this->reportService === null) {
            $this->reportService = new ReportService($this->getClient()->reportService());
        }

        return $this->reportService;
    }

    public function getImportExportService(): ImportExportService
    {
        if ($this->importExportService === null) {
            $this->importExportService = new ImportExportService($this->getClient()->importExportService());
        }

        return $this->importExportService;
    }

    public function getRepositoryService(): RepositoryService
    {
        if ($this->repositoryService === null) {
            $this->repositoryService = new RepositoryService($this->getClient()->repositoryService());
        }

        return $this->repositoryService;
    }
}
