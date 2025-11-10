<?php
// Migration runner: instantiate Database (constructor runs migrations) and print tables.
require_once __DIR__ . '/../vendor/autoload.php';

// Load .env if available
if (class_exists('\Dotenv\Dotenv')) {
    try {
        Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
    } catch (Throwable $e) {
        // ignore
    }
}

use NoteVault\Core\Database;

echo "Running migrations...\n";
try {
    $dbInstance = Database::getInstance();
    $pdo = $dbInstance->getConnection();
    echo "Migrations applied (DB connected).\n";

    // Show tables for verification
    $cfgDriver = getenv('NOTEVAULT_DB_DRIVER') ?: 'sqlite';
    if ($cfgDriver === 'mysql') {
        $stmt = $pdo->query('SHOW TABLES');
        $rows = $stmt->fetchAll(PDO::FETCH_NUM);
        echo "Tables:\n";
        foreach ($rows as $r) echo " - " . $r[0] . "\n";
    } else {
        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");
        $rows = $stmt->fetchAll(PDO::FETCH_NUM);
        echo "Tables:\n";
        foreach ($rows as $r) echo " - " . $r[0] . "\n";
    }
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Done.\n";
