<?php

/*
 * Tiny DB probe used by entrypoint.sh, before Laravel is involved (MySQL or PostgreSQL).
 *   php docker/db.php wait    → waits until the database accepts connections (max ~2 min)
 *   php docker/db.php fresh   → exit 0 if no migrations ran yet (empty database)
 */
$pgsql = getenv('DB_CONNECTION') === 'pgsql';
$host = getenv('DB_HOST') ?: ($pgsql ? 'postgres' : 'mysql');
$port = getenv('DB_PORT') ?: ($pgsql ? '5432' : '3306');
$database = getenv('DB_DATABASE');
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];

if ($pgsql) {
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s;sslmode=%s', $host, $port, $database, getenv('DB_SSLMODE') ?: 'prefer');
} else {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s', $host, $port, $database);
    if ($ca = getenv('MYSQL_ATTR_SSL_CA')) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
    }
}

$connect = fn () => new PDO($dsn, getenv('DB_USERNAME'), getenv('DB_PASSWORD') ?: '', $options);

if (($argv[1] ?? '') === 'wait') {
    for ($i = 0; $i < 60; $i++) {
        try {
            $connect();
            exit(0);
        } catch (PDOException $e) {
            fwrite(STDERR, 'Waiting for the database… '.$e->getMessage()."\n");
            sleep(2);
        }
    }
    exit(1);
}

$tables = $connect()->query("SELECT count(*) FROM information_schema.tables WHERE table_name = 'migrations' AND table_schema = ".($pgsql ? 'current_schema()' : 'database()'))->fetchColumn();
exit((int) $tables === 0 ? 0 : 1);
