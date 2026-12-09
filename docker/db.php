<?php

/*
 * Tiny DB probe used by entrypoint.sh, before Laravel is involved.
 *   php docker/db.php wait    → waits until MySQL accepts connections (max ~2 min)
 *   php docker/db.php fresh   → exit 0 if no migrations ran yet (empty database)
 */
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s', getenv('DB_HOST') ?: 'mysql', getenv('DB_PORT') ?: '3306', getenv('DB_DATABASE'));
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
if ($ca = getenv('MYSQL_ATTR_SSL_CA')) {
    $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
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

$pdo = $connect();
exit($pdo->query("SHOW TABLES LIKE 'migrations'")->fetchColumn() === false ? 0 : 1);
