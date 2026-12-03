<?php
/* Database connection (PDO). Every query in this project uses prepared statements. */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $c = app_config();
    $dsn = 'mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // errors become exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
        ]);
    } catch (PDOException $e) {
        // Never show the password or host details to visitors.
        error_log('DB connection failed: ' . $e->getMessage());
        fail_safely('The website cannot reach its database right now. Please try again later.');
    }
    return $pdo;
}
