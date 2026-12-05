<?php
declare(strict_types=1);

/*
 * boot.php runs first on every request (index.php loads it).
 * 1. Reads settings.php (or settings.sample.php on your own computer)
 * 2. Loads the helper files
 * 3. Starts the staff session
 * 4. Shows a friendly page instead of PHP errors
 */

define('LOMI_ROOT', dirname(__DIR__));

$settingsFile = is_file(LOMI_ROOT . '/settings.php') ? LOMI_ROOT . '/settings.php' : LOMI_ROOT . '/settings.sample.php';
$settings = require $settingsFile;

date_default_timezone_set('Asia/Manila');
ini_set('display_errors', '0');     // never show raw errors (they can contain passwords or SQL)
error_reporting(E_ALL);

require __DIR__ . '/db.php';
require __DIR__ . '/html.php';
require __DIR__ . '/staff.php';
require __DIR__ . '/input.php';
require __DIR__ . '/rules.php';
require __DIR__ . '/actions.php';

set_exception_handler('crash_page');
start_staff_session();

/** Shown when something goes wrong. The real error goes to the PHP error log, not to the visitor. */
function crash_page(Throwable $error): void
{
    error_log('Lomi House: ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());
    $code = $error instanceof PDOException ? (string) ($error->errorInfo[1] ?? $error->getCode()) : '';

    $heading = 'Something went wrong';
    $text = 'The page could not be loaded. Please go back and try again.';
    if (in_array($code, ['1049', '1045', '2002', '2005'], true)) {
        $heading = 'The database is not reachable';
        $text = 'Check that MySQL is running and that the database name, user and password in settings.php are correct.';
    } elseif ($code === '1146' || ($error instanceof PDOException && $error->getCode() === '42S02')) {
        $heading = 'The tables are missing';
        $text = 'Import sql/1_create_tables.sql and then sql/2_sample_records.sql in phpMyAdmin.';
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    $title = $heading;
    require LOMI_ROOT . '/parts/plain_top.php';
    echo '<div class="sign-card"><h1>' . e($heading) . '</h1><p>' . e($text) . '</p>'
        . '<p><a class="btn" href="index.php">Back to the kitchen board</a></p></div>';
    require LOMI_ROOT . '/parts/plain_bottom.php';
}
