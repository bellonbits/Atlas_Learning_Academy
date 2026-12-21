<?php
/**
 * Database Configuration
 *
 * Supports discrete CRAFT_DB_* environment variables as well as a standard
 * PostgreSQL DATABASE_URL (e.g., from Supabase or Neon Postgres).
 */

use craft\config\DbConfig;
use craft\helpers\App;

$databaseUrl = App::env('DATABASE_URL');

if ($databaseUrl) {
    $parts = parse_url($databaseUrl);
    $scheme = strtolower($parts['scheme'] ?? 'pgsql');
    $driver = in_array($scheme, ['postgres', 'postgresql'], true) ? 'pgsql' : $scheme;
    $server = $parts['host'] ?? '127.0.0.1';
    $port = $parts['port'] ?? 5432;
    $user = isset($parts['user']) ? urldecode($parts['user']) : 'postgres';
    $password = isset($parts['pass']) ? urldecode($parts['pass']) : '';
    $database = ltrim($parts['path'] ?? '', '/');
    $dsn = sprintf('%s:host=%s;port=%s;dbname=%s', $driver, $server, $port, $database);

    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    if (!empty($query['sslmode'])) {
        $dsn .= ';sslmode=' . $query['sslmode'];
    } elseif ($server !== '127.0.0.1' && $server !== 'localhost' && !str_starts_with($server, '/')) {
        $dsn .= ';sslmode=require';
    }

    $attributes = [];
    if ((int)$port === 6543 || str_contains($server, 'pooler.supabase.com')) {
        $attributes[\PDO::ATTR_EMULATE_PREPARES] = true;
    }

    $dbConfig = DbConfig::create()
        ->dsn($dsn)
        ->user($user)
        ->password($password)
        ->schema(App::env('CRAFT_DB_SCHEMA') ?: 'public')
        ->tablePrefix(App::env('CRAFT_DB_TABLE_PREFIX') ?: '');

    if ($attributes) {
        $dbConfig->attributes = $attributes;
    }

    return $dbConfig;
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
