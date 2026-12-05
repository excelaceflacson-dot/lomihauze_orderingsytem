<?php
declare(strict_types=1);
defined('LOMI_ROOT') || exit; // only runs when opened through index.php

/*
 * db.php – the database connection and five small query helpers.
 * Every query that contains a typed value uses a ? placeholder (prepared statement),
 * so a value can never change the SQL itself (protection against SQL injection).
 */

/** The one PDO connection, opened the first time it is needed. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        global $settings;
        $dsn = 'mysql:host=' . $settings['db_host'] . ';port=' . $settings['db_port']
            . ';dbname=' . $settings['db_name'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $settings['db_user'], $settings['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,         // errors become exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,    // rows as ['Column' => value]
            PDO::ATTR_EMULATE_PREPARES => false,                 // real prepared statements
        ]);
    }
    return $pdo;
}

/** Run a query and return all rows. */
function rows(string $sql, array $args = []): array
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    return $statement->fetchAll();
}

/** Run a query and return the first row, or null. */
function row(string $sql, array $args = []): ?array
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    $found = $statement->fetch();
    return $found === false ? null : $found;
}

/** Run a query and return the first column of the first row, or null. */
function value(string $sql, array $args = [])
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    $found = $statement->fetchColumn();
    return $found === false ? null : $found;
}

/** Run INSERT, UPDATE or DELETE. Returns the number of changed rows. */
function run(string $sql, array $args = []): int
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    return $statement->rowCount();
}

/**
 * Run several changes as one transaction: all of them are saved, or none.
 * If anything fails, rollBack() undoes the changes already made.
 */
function all_or_nothing(callable $work)
{
    db()->beginTransaction();
    try {
        $result = $work();
        db()->commit();
        return $result;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}
