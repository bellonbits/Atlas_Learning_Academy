<?php
/**
 * Database Configuration
 *
 * Supports discrete CRAFT_DB_* environment variables as well as a standard
 * PostgreSQL DATABASE_URL (e.g., from Neon Postgres on Vercel).
 */

use craft\config\DbConfig;
use craft\helpers\App;

$databaseUrl = App::env('DATABASE_URL');

if ($databaseUrl) {
    $parts = parse_url($databaseUrl);
    $driver = ($parts['scheme'] ?? 'pgsql') === 'postgres' ? 'pgsql' : ($parts['scheme'] ?? 'pgsql');
    $server = $parts['host'] ?? '127.0.0.1';
    $port = $parts['port'] ?? 5432;
    $user = $parts['user'] ?? 'postgres';
    $password = $parts['pass'] ?? '';
    $database = ltrim($parts['path'] ?? '', '/');
    $dsn = sprintf('%s:host=%s;port=%s;dbname=%s', $driver, $server, $port, $database);

    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
        if (!empty($query['sslmode'])) {
            $dsn .= ';sslmode=' . $query['sslmode'];
        }
    }

    return DbConfig::create()
        ->dsn($dsn)
        ->user($user)
        ->password($password)
        ->schema(App::env('CRAFT_DB_SCHEMA') ?: 'public')
        ->tablePrefix(App::env('CRAFT_DB_TABLE_PREFIX') ?: '');
}

return DbConfig::create()
    ->driver(App::env('CRAFT_DB_DRIVER') ?: 'pgsql')
    ->server(App::env('CRAFT_DB_SERVER') ?: '127.0.0.1')
    ->port((int)(App::env('CRAFT_DB_PORT') ?: 5432))
    ->database(App::env('CRAFT_DB_DATABASE') ?: 'atlas_academy')
    ->user(App::env('CRAFT_DB_USER') ?: 'postgres')
    ->password(App::env('CRAFT_DB_PASSWORD') ?: '')
    ->schema(App::env('CRAFT_DB_SCHEMA') ?: 'public')
    ->tablePrefix(App::env('CRAFT_DB_TABLE_PREFIX') ?: '');
