<?php
namespace NoteVault\Core;

use PDO;
use PDOException;

class Database
{
    private static $instance;
    private $pdo;
    private $config;

    private function __construct()
    {
        $this->config = Config::get();

        if ($this->config['driver'] === 'mysql') {
            $host = $this->config['host'];
            $port = $this->config['port'];
            $db = $this->config['database'];
            $user = $this->config['user'];
            $pass = $this->config['pass'];
            $charset = $this->config['charset'] ?? 'utf8mb4';
            $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
        } else {
            // Default to SQLite file inside project for portability
            $dbPath = $this->config['path'] ?? (__DIR__ . '/../../data/notevault.sqlite');
            $dir = dirname($dbPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $dsn = "sqlite:" . $dbPath;
        }

        try {
            $this->pdo = new PDO($dsn, $user ?? null, $pass ?? null);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // Emulate prepares disabled for MySQL for safety
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            $this->initialize();
        } catch (PDOException $e) {
            throw $e;
        }
    }

    public static function getInstance()
    {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    private function initialize()
    {
        // Create tables if they don't exist. Use driver-specific DDL where needed.
        if ($this->config['driver'] === 'mysql') {
            // MySQL DDL
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=1;');
            $this->pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    reset_token VARCHAR(255),
    reset_expires INT,
    created_at INT NOT NULL,
    updated_at INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL
            );

            $this->pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title TEXT NOT NULL,
    content TEXT NOT NULL,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    created_at INT NOT NULL,
    updated_at INT NOT NULL,
    CONSTRAINT fk_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL
            );
        } else {
            // SQLite DDL
            $this->pdo->exec('PRAGMA foreign_keys = ON;');

            $this->pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    reset_token TEXT,
    reset_expires INTEGER,
    created_at INTEGER NOT NULL,
    updated_at INTEGER NOT NULL
);
SQL
            );

            $this->pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS notes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    content TEXT NOT NULL,
    is_archived INTEGER NOT NULL DEFAULT 0,
    created_at INTEGER NOT NULL,
    updated_at INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
SQL
            );
        }
    }
}
