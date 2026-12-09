<?php

/*
 * Tiny DB probe used by entrypoint.sh, before Laravel is involved.
 *   php docker/db.php wait    → waits until MySQL accepts connections (max ~2 min)
 *   php docker/db.php fresh   → exit 0 if no migrations ran yet (empty database)
 */
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s', getenv('DB_HOST') ?: 'mysql', getenv('DB_PORT') ?: '3306', getenv('DB_DATABASE'));
$connect = fn () => new PDO($dsn, getenv('DB_USERNAME'), getenv('DB_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

if (($argv[1] ?? '') === 'wait') {
    for ($i = 0; $i < 60; $i++) {
        try {
            $connect();
            exit(0);
        } catch (PDOException) {
            fwrite(STDERR, "Waiting for the database…\n");
            sleep(2);
        }
    }
    exit(1);
}

$pdo = $connect();
exit($pdo->query("SHOW TABLES LIKE 'migrations'")->fetchColumn() === false ? 0 : 1);
