<?php
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val);
        if (getenv($key) === false) {
            putenv("{$key}={$val}");
        }
    }
}

function getDbConnection(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $databaseUrl = getenv('DATABASE_URL');
// Mode sur neon toutes les infos pour se co à la bdd sont sur le site
        if ($databaseUrl) {
            $parsed = parse_url($databaseUrl);
            $host = $parsed['host'] ?? 'localhost';
            $port = $parsed['port'] ?? '5432';
            $name = ltrim($parsed['path'] ?? '', '/');
            $user = $parsed['user'] ?? '';
            $pass = $parsed['pass'] ?? '';
            parse_str($parsed['query'] ?? '', $query);
            $sslmode = $query['sslmode'] ?? 'require';
        } // Mode local btw ne pas mettre de vrai mdp dedans lol 
        else {
            $host = getenv('DB_HOST') ?: 'localhost';
            $port = getenv('DB_PORT') ?: '5432';
            $name = getenv('DB_NAME') ?: 'boggle_sae';
            $user = getenv('DB_USER') ?: 'postgres';
            $pass = getenv('DB_PASS') ?: '';
            $sslmode = getenv('DB_SSLMODE') ?: 'prefer';
        }

        $dsn = "pgsql:host={$host};port={$port};dbname={$name};sslmode={$sslmode}";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}