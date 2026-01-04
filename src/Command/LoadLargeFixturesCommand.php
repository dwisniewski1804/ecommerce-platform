<?php
declare(strict_types=1);

namespace App\Command;

use App\DataFixtures\LargeGameFixtures;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Loader;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:fixtures:load-large',
    description: 'Load 10,000 games from CSV file for performance testing'
)]
class LoadLargeFixturesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('append', null, InputOption::VALUE_NONE, 'Append data instead of purging database')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would be loaded without actually loading')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Skip confirmation prompt');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$input->getOption('append') && !$input->getOption('force')) {
            $io->warning('This will purge the database. Use --append to keep existing data.');
            if (!$io->confirm('Do you want to continue?', false)) {
                return Command::FAILURE;
            }
        }

        if ($input->getOption('dry-run')) {
            $io->info('Dry run mode - no data will be loaded');
            $io->info('Would load fixture: LargeGameFixtures');
            return Command::SUCCESS;
        }

        // Purge database first if not appending
        if (!$input->getOption('append')) {
            $io->info('Purging database...');
            $conn = $this->entityManager->getConnection();
            $platform = $conn->getDatabasePlatform();
            $isPostgres = $platform instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform;
            
            $conn->executeStatement('DELETE FROM products');
            
            // VACUUM is SQLite-specific, PostgreSQL doesn't need it
            if (!$isPostgres) {
                $conn->executeStatement('VACUUM');
            }
            
            $this->entityManager->clear();
            $io->info('Database purged.');
        }

        // Verify database is empty
        $conn = $this->entityManager->getConnection();
        $count = $conn->executeQuery('SELECT COUNT(*) FROM products')->fetchOne();
        if ($count > 0 && !$input->getOption('append')) {
            $io->warning(sprintf('Database still contains %d products. Purging again...', $count));
            $conn->executeStatement('DELETE FROM products');
            $platform = $conn->getDatabasePlatform();
            $isPostgres = $platform instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform;
            if (!$isPostgres) {
                $conn->executeStatement('VACUUM');
            }
        }
        
        // Use direct PHP script for reliable loading (bypasses Doctrine issues)
        $scriptPath = $this->getApplication()->getKernel()->getProjectDir() . '/load_games.php';
        
        if (!file_exists($scriptPath)) {
            $io->error('load_games.php script not found. Falling back to fixture loader.');
            // Fallback to fixture
            $fixture = new LargeGameFixtures();
            try {
                $io->info('Loading games from CSV...');
                $fixture->load($this->entityManager);
                $finalCount = $conn->executeQuery('SELECT COUNT(*) FROM products')->fetchOne();
                $io->success(sprintf('Loaded %d games.', $finalCount));
                return Command::SUCCESS;
            } catch (\Exception $e) {
                $io->error('Failed: ' . $e->getMessage());
                return Command::FAILURE;
            }
        }
        
        try {
            $io->info('Loading games from CSV using direct script...');
            $output = [];
            $returnCode = 0;
            exec(sprintf('php %s 2>&1', escapeshellarg($scriptPath)), $output, $returnCode);
            
            foreach ($output as $line) {
                $io->writeln($line);
            }
            
            $finalCount = $conn->executeQuery('SELECT COUNT(*) FROM products')->fetchOne();
            $io->success(sprintf('Large fixtures loaded successfully! Total: %d games.', $finalCount));
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Failed to load fixtures: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}

