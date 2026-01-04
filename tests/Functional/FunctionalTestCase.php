<?php
declare(strict_types=1);

namespace App\Tests\Functional;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

abstract class FunctionalTestCase extends WebTestCase
{
    protected $client;
    protected EntityManagerInterface $entityManager;
    protected Connection $connection;
    protected static bool $databaseInitialized = false;

    protected static function getKernelClass(): string
    {
        return \App\Kernel::class;
    }

    protected function setUp(): void
    {
        // Ensure test environment is set
        $_SERVER['APP_ENV'] = 'test';
        $_ENV['APP_ENV'] = 'test';
        
        parent::setUp();
        $this->client = static::createClient();
        
        // Get the entity manager and connection
        $container = static::getContainer();
        $this->entityManager = $container->get('doctrine')->getManager();
        $this->connection = $this->entityManager->getConnection();
        
        // Run migrations if not already done
        if (!self::$databaseInitialized) {
            // Use the kernel from the container (already booted by createClient)
            $kernel = self::$kernel ?? static::getKernel();
            $this->runMigrations($kernel);
            self::$databaseInitialized = true;
        }
        
        // Clear database BEFORE each test to ensure clean state
        // This ensures test isolation even if previous test failed
        $this->clearDatabase();
    }

    protected function tearDown(): void
    {
        // Clear all database tables to ensure test isolation
        // This approach is more reliable for SQLite than transactions
        // because Doctrine's flush() commits transactions automatically
        if (isset($this->connection)) {
            $this->clearDatabase();
        }
        
        // Clear entity manager to detach all entities
        if (isset($this->entityManager)) {
            $this->entityManager->clear();
        }
        
        parent::tearDown();
    }

    private function clearDatabase(): void
    {
        // Clear all tables to ensure clean state between tests
        // Use TRUNCATE for PostgreSQL (faster) or DELETE for SQLite
        $platform = $this->connection->getDatabasePlatform();
        $isPostgres = $platform instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform;
        
        try {
            if ($isPostgres) {
                // PostgreSQL: Use TRUNCATE CASCADE for faster cleanup
                $this->connection->executeStatement('TRUNCATE TABLE cart_items, carts, products RESTART IDENTITY CASCADE');
            } else {
                // SQLite: Disable foreign key checks temporarily
                try {
                    $this->connection->executeStatement('PRAGMA foreign_keys = OFF');
                } catch (\Exception $e) {
                    // Ignore if not SQLite
                }
                
                $this->connection->executeStatement('DELETE FROM cart_items');
                $this->connection->executeStatement('DELETE FROM carts');
                $this->connection->executeStatement('DELETE FROM products');
                
                // Reset auto-increment sequences for SQLite
                try {
                    $this->connection->executeStatement('DELETE FROM sqlite_sequence WHERE name IN (\'cart_items\')');
                } catch (\Exception $e) {
                    // Ignore if not SQLite
                }
                
                try {
                    $this->connection->executeStatement('PRAGMA foreign_keys = ON');
                } catch (\Exception $e) {
                    // Ignore if not SQLite
                }
            }
        } catch (\Exception $e) {
            // Fallback: just delete if TRUNCATE fails
            try {
                $this->connection->executeStatement('DELETE FROM cart_items');
                $this->connection->executeStatement('DELETE FROM carts');
                $this->connection->executeStatement('DELETE FROM products');
            } catch (\Exception $e2) {
                // Ignore errors during cleanup
            }
        }
    }

    private function runMigrations($kernel): void
    {
        // Use Symfony console to run migrations programmatically
        // This ensures we use the exact same migration system as production
        $application = new Application($kernel);
        $application->setAutoExit(false);
        
        $input = new ArrayInput([
            'command' => 'doctrine:migrations:migrate',
            '--no-interaction' => true,
            '--quiet' => true,
        ]);
        
        $output = new NullOutput();
        $application->run($input, $output);
    }
}

