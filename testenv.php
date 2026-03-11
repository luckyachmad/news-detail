<?php
require __DIR__ . '/vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createUnsafeImmutable(__DIR__);
$dotenv->safeLoad();
echo "SERVER['DB_DSN'] = " . ($_SERVER['DB_DSN'] ?? 'Not Set') . "\n";
echo "ENV['DB_DSN'] = " . ($_ENV['DB_DSN'] ?? 'Not Set') . "\n";
