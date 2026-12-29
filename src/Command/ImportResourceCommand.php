<?php

namespace Hboie\JasperReportBundle\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use Hboie\JasperReportBundle\ImportExportService;

#[AsCommand(
    name: 'jasper:import:resource',
    description: 'Import Resource to Jasper-Server'
)]
class ImportResourceCommand extends Command
{
    public function __construct(private ImportExportService $importService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('filename', InputArgument::REQUIRED, 'filename')
            ->addArgument('includebrokenDependencies', InputArgument::OPTIONAL,
                'include broken dependencies');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $includebrokenDependencies = false;

        if ($input->getArgument('filename') != "") {
            $filename = $input->getArgument('filename');
        } else {
            return Command::FAILURE;
        }

        if ($input->getArgument('includebrokenDependencies') == "true") {
            $includebrokenDependencies = true;
        }

        $this->importService->importResource($filename, $includebrokenDependencies, 2, false);

        return Command::SUCCESS;
    }
}
