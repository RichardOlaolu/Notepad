<?php
// Simple script to check DB connection and list tables.
require_once __DIR__ . '/../vendor/autoload.php';

// Load env if available
if (class_exists('\Dotenv\Dotenv')) {
    try {
        Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
    } catch (Throwable $e) {}
}

use NoteVault\Core\Config;
use NoteVault\Core\Database;

echo "NoteVault DB check\n";
$cfg = Config::get();
echo "Driver: " . ($cfg['driver'] ?? 'sqlite') . "\n";

try {
    $db = Database::getInstance()->getConnection();
} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

$driver = $cfg['driver'] ?? 'sqlite';
if ($driver === 'mysql') {
    $stmt = $db->query('SHOW TABLES');
    $rows = $stmt->fetchAll(PDO::FETCH_NUM);
    echo "Tables:\n";
    foreach ($rows as $r) echo " - " . $r[0] . "\n";
} else {
    $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");
    $rows = $stmt->fetchAll(PDO::FETCH_NUM);
    echo "Tables:\n";
    foreach ($rows as $r) echo " - " . $r[0] . "\n";
}

echo "Done.\n";
