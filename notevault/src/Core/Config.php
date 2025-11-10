<?php
namespace NoteVault\Core;

class Config
{
    public static function get(array $overrides = []): array
    {
        $driver = getenv('NOTEVAULT_DB_DRIVER') ?: ($overrides['driver'] ?? 'sqlite');

        $config = ['driver' => $driver];

        if ($driver === 'mysql') {
            $config['host'] = getenv('NOTEVAULT_DB_HOST') ?: ($overrides['host'] ?? '127.0.0.1');
            $config['port'] = getenv('NOTEVAULT_DB_PORT') ?: ($overrides['port'] ?? '3306');
            $config['database'] = getenv('NOTEVAULT_DB_NAME') ?: ($overrides['database'] ?? 'notevault');
            $config['user'] = getenv('NOTEVAULT_DB_USER') ?: ($overrides['user'] ?? 'root');
            $config['pass'] = getenv('NOTEVAULT_DB_PASS') ?: ($overrides['pass'] ?? '');
            $config['charset'] = getenv('NOTEVAULT_DB_CHARSET') ?: ($overrides['charset'] ?? 'utf8mb4');
        } else {
            // sqlite default
            $config['path'] = $overrides['path'] ?? __DIR__ . '/../../data/notevault.sqlite';
        }

        // JWT secret can be provided via env; JWTHandler also checks file fallback
        $config['jwt_secret'] = getenv('NOTEVAULT_JWT_SECRET') ?: null;

        return $config;
    }
}
