<?php
declare(strict_types=1);

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Uid\Uuid;

class LargeGameFixtures extends Fixture
{
    private function getCsvPath(): string
    {
        $possiblePaths = [
            __DIR__ . '/../../data/games_10k.csv',
            dirname(__DIR__, 2) . '/data/games_10k.csv',
            getcwd() . '/data/games_10k.csv',
            '/var/www/html/data/games_10k.csv',
        ];

        foreach ($possiblePaths as $path) {
            $realPath = realpath($path);
            if ($realPath !== false && file_exists($realPath)) {
                return $realPath;
            }
        }

        return __DIR__ . '/../../data/games_10k.csv';
    }

    public function load(ObjectManager $manager): void
    {
        $csvPath = $this->getCsvPath();
        
        if (!file_exists($csvPath)) {
            throw new \RuntimeException(
                sprintf('CSV file not found. Tried: %s. Please generate data/games_10k.csv first.', $csvPath)
            );
        }

        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            throw new \RuntimeException('Failed to open CSV file: ' . $csvPath);
        }

        // Skip header row
        fgetcsv($handle);

        // Get native PDO connection for better control
        $conn = $manager->getConnection()->getNativeConnection();
        if (!($conn instanceof \PDO)) {
            // Fallback to Doctrine connection if not PDO
            $conn = $manager->getConnection();
        }
        
        // Detect database platform for SQL syntax
        $platform = $manager->getConnection()->getDatabasePlatform();
        $isPostgres = $platform instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform;
        
        $inserted = 0;
        $skipped = 0;
        $rowNum = 0;
        
        // Use PostgreSQL-compatible syntax (ON CONFLICT) or SQLite (OR IGNORE)
        if ($isPostgres) {
            $sql = 'INSERT INTO products (id, title, price_cents, created_at, updated_at) VALUES (?, ?, ?, ?, ?) ON CONFLICT (title) DO NOTHING';
        } else {
            $sql = 'INSERT OR IGNORE INTO products (id, title, price_cents, created_at, updated_at) VALUES (?, ?, ?, ?, ?)';
        }

        // Process each row individually
        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            
            if (count($row) < 2) {
                continue;
            }

            $title = trim($row[0]);
            $price = (int) trim($row[1]);

            if (empty($title) || $price < 0) {
                continue;
            }

            try {
                if ($conn instanceof \PDO) {
                    // Use native PDO
                    $stmt = $conn->prepare($sql);
                    $result = $stmt->execute([
                        (string) Uuid::v4(),
                        $title,
                        $price,
                        (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
                        null,
                    ]);
                    
                    if ($result && $stmt->rowCount() > 0) {
                        $inserted++;
                    } else {
                        $skipped++;
                    }
                } else {
                    // Fallback to Doctrine
                    $stmt = $conn->prepare($sql);
                    $result = $stmt->executeStatement([
                        (string) Uuid::v4(),
                        $title,
                        $price,
                        (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
                        null,
                    ]);
                    
                    if ($result > 0) {
                        $inserted++;
                    } else {
                        $skipped++;
                    }
                }
                
                // Progress update every 1000 items
                if ($inserted % 1000 === 0) {
                    fprintf(STDERR, "Loaded %d games...\n", $inserted);
                }
                
                // Clear entity manager every 100 items to free memory and avoid issues
                if ($inserted % 100 === 0) {
                    $manager->clear();
                    // Also get fresh connection
                    $conn = $manager->getConnection()->getNativeConnection();
                    if (!($conn instanceof \PDO)) {
                        $conn = $manager->getConnection();
                    }
                }
            } catch (\Exception $e) {
                // Skip on any error and continue - don't let one error stop everything
                $skipped++;
                // Clear manager on error to reset state
                $manager->clear();
                $conn = $manager->getConnection()->getNativeConnection();
                if (!($conn instanceof \PDO)) {
                    $conn = $manager->getConnection();
                }
                continue;
            }
        }

        fclose($handle);
        
        fprintf(STDERR, "\n=== Summary ===\n");
        fprintf(STDERR, "Loaded: %d games\n", $inserted);
        fprintf(STDERR, "Skipped: %d games (duplicates or errors)\n", $skipped);
    }
}
