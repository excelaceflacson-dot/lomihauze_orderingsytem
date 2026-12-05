<?php
declare(strict_types=1);

/*
 * Lomi House Food Ordering System – the front door.
 * Every page opens through this file: index.php?p=orders, index.php?p=order&id=4, ...
 * The page files are in pages/, which visitors cannot open directly (pages/.htaccess).
 */

require __DIR__ . '/lib/boot.php';
require __DIR__ . '/parts/pads.php';

$pages = [
    'kitchen' => 'kitchen.php',        // dashboard
    'orders' => 'orders.php',          // all orders as tickets
    'order' => 'order.php',            // one order: dishes, payments, delivery
    'menu' => 'menu.php',              // dishes and categories
    'customers' => 'customers.php',    // customers and their addresses
    'payments' => 'payments.php',
    'deliveries' => 'deliveries.php',
    'signin' => 'signin.php',
    'signout' => 'signout.php',
    'password' => 'password.php',      // makes a password hash for settings.php
];

$p = $_GET['p'] ?? 'kitchen';
if (!is_string($p) || !isset($pages[$p])) {
    http_response_code(404);
    $p = 'kitchen';
    note('bad', 'That page does not exist, so here is the kitchen board.');
}

// When guests may not look around (settings: guests_can_view = false), every page needs a sign-in.
if (!$settings['guests_can_view'] && !is_staff() && !in_array($p, ['signin', 'password'], true)) {
    go('signin');
}

require __DIR__ . '/pages/' . $pages[$p];
