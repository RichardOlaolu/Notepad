<?php
require __DIR__ . '/../vendor/autoload.php';
use Dotenv\Dotenv;
try {
    $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->safeLoad();
    echo "DOTENV OK\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
