#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

// Load environment
$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

// Get database URL from environment
$dbUrl = $_ENV['DATABASE_URL'] ?? 'sqlite:///%kernel.project_dir%/var/data.db';
$dbUrl = str_replace('%kernel.project_dir%', __DIR__, $dbUrl);

// Parse database URL to determine type and connection details
$isPostgres = strpos($dbUrl, 'pgsql://') === 0 || strpos($dbUrl, 'postgresql://') === 0;

if ($isPostgres) {
    // Parse PostgreSQL connection string: pgsql://user:password@host:port/dbname
    $parsed = parse_url($dbUrl);
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s',
        $parsed['host'] ?? 'localhost',
        $parsed['port'] ?? 5432,
        ltrim($parsed['path'] ?? '/app', '/')
    );
    $pdo = new PDO($dsn, $parsed['user'] ?? 'app', $parsed['pass'] ?? '');
} else {
    // SQLite connection
    $dbPath = str_replace('sqlite:///', '', $dbUrl);
    $pdo = new PDO('sqlite:' . $dbPath);
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Open CSV
$csvPath = __DIR__ . '/data/games_10k.csv';
if (!file_exists($csvPath)) {
    die("CSV file not found: $csvPath\n");
}

$handle = fopen($csvPath, 'r');
if (!$handle) {
    die("Failed to open CSV file\n");
}

// Skip header
fgetcsv($handle);

// Prepare statement - use PostgreSQL ON CONFLICT or SQLite OR IGNORE
if ($isPostgres) {
    $sql = 'INSERT INTO products (id, title, price_cents, created_at, updated_at) VALUES (?, ?, ?, ?, ?) ON CONFLICT (title) DO NOTHING';
} else {
    $sql = 'INSERT OR IGNORE INTO products (id, title, price_cents, created_at, updated_at) VALUES (?, ?, ?, ?, ?)';
}
$stmt = $pdo->prepare($sql);

$inserted = 0;
$skipped = 0;
$rowNum = 0;

echo "Loading games from CSV...\n";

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
        $result = $stmt->execute([
            (string) \Symfony\Component\Uid\Uuid::v4(),
            $title,
            $price,
            (new DateTimeImmutable())->format('Y-m-d H:i:s'),
            null,
        ]);
        
        if ($stmt->rowCount() > 0) {
            $inserted++;
            if ($inserted % 1000 === 0) {
                echo "Loaded $inserted games...\n";
            }
        } else {
            $skipped++;
        }
    } catch (Exception $e) {
        $skipped++;
        if ($skipped <= 10) {
            echo "Skipped row $rowNum: " . substr($e->getMessage(), 0, 80) . "\n";
        }
        continue;
    }
}

fclose($handle);

echo "\n=== Summary ===\n";
echo "Loaded: $inserted games\n";
echo "Skipped: $skipped games\n";
echo "Total processed: " . ($inserted + $skipped) . " games\n";

