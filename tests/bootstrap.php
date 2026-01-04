<?php
declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// In test environment, don't let .env override PHPUnit's DATABASE_URL
// PHPUnit sets DATABASE_URL via phpunit.xml.dist, which should take precedence
if (method_exists(Dotenv::class, 'bootEnv')) {
    // Only load .env if we're not in test environment or if DATABASE_URL isn't already set
    if (($_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? 'dev') !== 'test' || !isset($_ENV['DATABASE_URL'])) {
        (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
    }
}

if ($_SERVER['APP_DEBUG'] ?? false) {
    umask(0000);
}
